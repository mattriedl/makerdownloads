<?php

namespace App\Http\Controllers;

use App\Models\Download;
use App\Models\Item;
use App\Models\ItemLink;
use App\Support\FolderZip;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Download flow:
 *  1. countdown(): the ad page with a timer (skipped when the countdown is off or for members).
 *     It stores a "ready at" time in the visitor's session for this link.
 *  2. go(): reached only through a signed, short-lived link AND only once the session's ready
 *     time has passed, so copying the link out of the page source cannot skip the wait.
 *     It records the download and redirects to the external site, streams a hosted file, or
 *     zips a library folder on the fly (one zip per format choice).
 */
class DownloadController extends Controller
{
    /** How long a finished countdown stays valid, so the button keeps working for a while. */
    private const TICKET_MINUTES = 30;

    public function countdown(Request $request, Item $item, ?ItemLink $link = null): View|RedirectResponse
    {
        abort_unless($item->isPublished(), 404);

        $links = $item->activeLinks()->get();
        $link = $link && $link->item_id === $item->id && $link->is_active ? $link : $links->first();
        abort_if($link === null, 404);

        $goUrl = URL::temporarySignedRoute('items.go', now()->addMinutes(self::TICKET_MINUTES), ['item' => $item, 'link' => $link]);

        $user = $request->user();
        $seconds = (int) setting('countdown_seconds', 10);
        $skip = ! setting('countdown_enabled', true) || $seconds <= 0 || ($user && $user->isMember());
        $seconds = $skip ? 0 : min($seconds, 60);

        // The server decides when the link becomes usable, not the page's timer.
        $request->session()->put(self::ticketKey($link), now()->addSeconds($seconds)->getTimestamp());

        if ($skip) {
            return redirect()->to($goUrl);
        }

        return view('items.countdown', [
            'item' => $item->load('category'),
            'link' => $link,
            'links' => $links,
            'seconds' => $seconds,
            'goUrl' => $goUrl,
        ]);
    }

    public function go(Request $request, Item $item, ItemLink $link): Response
    {
        abort_unless($item->isPublished() && $link->item_id === $item->id && $link->is_active, 404);

        // No countdown ticket (link copied from elsewhere) or the timer has not finished: back to the countdown.
        $readyAt = $request->session()->get(self::ticketKey($link));
        if (! $readyAt || now()->getTimestamp() < $readyAt || now()->getTimestamp() > $readyAt + self::TICKET_MINUTES * 60) {
            return redirect()->route('items.get', ['item' => $item, 'link' => $link])
                ->with('status', 'Please wait for the countdown to finish, then use the download button.');
        }

        if ($link->type === ItemLink::TYPE_HOSTED) {
            abort_unless($link->file_path && Storage::disk('local')->exists($link->file_path), 404);
            abort_unless($link->isSafeToServe(), 503, 'This file is still being checked for viruses. Please try again in a few minutes.');

            $this->record($request, $item, $link);

            return Storage::disk('local')->download($link->file_path);
        }

        if ($link->type === ItemLink::TYPE_FOLDER) {
            $files = $link->folderFiles();
            abort_if($files === [], 404);

            $this->record($request, $item, $link);

            // A single file (e.g. a .rar) is sent as itself, with resume support; several files become one zip.
            if (count($files) === 1) {
                $path = array_key_first($files);

                return response()->download($path, basename($path));
            }

            return FolderZip::stream($files, FolderZip::fileName($item, $link));
        }

        abort_unless(filter_var($link->url, FILTER_VALIDATE_URL) && preg_match('#^https?://#i', $link->url), 404);

        $this->record($request, $item, $link);

        return redirect()->away($link->url);
    }

    public static function ticketKey(ItemLink $link): string
    {
        return 'download_ready.'.$link->id;
    }

    /** One counted download per visitor, item and hour, so refreshes don't inflate the numbers. */
    private function record(Request $request, Item $item, ItemLink $link): void
    {
        $ipHash = Download::hashIp($request->ip());
        $key = 'dl:'.$item->id.':'.($request->user()?->id ?? $ipHash);

        if (! Cache::add($key, true, now()->addHour())) {
            return;
        }

        Download::create([
            'item_id' => $item->id,
            'item_link_id' => $link->id,
            'user_id' => $request->user()?->id,
            'ip_hash' => $ipHash,
            'referrer' => mb_substr((string) $request->headers->get('referer'), 0, 255) ?: null,
        ]);

        Item::whereKey($item->id)->increment('download_count');
        ItemLink::whereKey($link->id)->increment('click_count');
    }
}
