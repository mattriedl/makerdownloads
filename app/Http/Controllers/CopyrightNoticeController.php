<?php

namespace App\Http\Controllers;

use App\Models\ContactMessage;
use App\Models\Download;
use App\Models\Item;
use App\Models\Report;
use App\Support\Captcha;
use App\Support\Notifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Copyright (DMCA) notices: a form that collects every element a valid notice needs
 * (17 U.S.C. § 512(c)(3)), files it for the admin, and opens a copyright report on each
 * listed item of this site so it can be taken down from the Reports screen.
 */
class CopyrightNoticeController extends Controller
{
    public function create(Request $request): View
    {
        $item = $request->filled('item') ? Item::published()->where('slug', $request->query('item'))->first() : null;

        return view('copyright.notice', ['prefill' => $item ? route('items.show', $item) : null]);
    }

    public function store(Request $request): RedirectResponse
    {
        if (filled($request->input('website'))) { // honeypot
            return redirect()->route('copyright.create')->with('status', 'Thanks, your notice was received.');
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'company' => ['nullable', 'string', 'max:160'],
            'role' => ['required', 'in:owner,agent'],
            'email' => ['required', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:40'],
            'address' => ['required', 'string', 'max:500'],
            'work' => ['required', 'string', 'min:10', 'max:3000'],
            'original_url' => ['nullable', 'url', 'max:500'],
            'infringing_urls' => ['required', 'string', 'max:5000'],
            'good_faith' => ['accepted'],
            'accuracy' => ['accepted'],
            'signature' => ['required', 'string', 'max:120'],
            ...Captcha::rules(),
        ], [
            'good_faith.accepted' => 'Please confirm the good-faith statement.',
            'accuracy.accepted' => 'Please confirm the accuracy statement.',
            'infringing_urls.required' => 'List the page(s) on this site where the material appears.',
        ]);

        $data += ['company' => null, 'phone' => null, 'original_url' => null];
        $urls = array_values(array_filter(array_map('trim', preg_split('/[\s,]+/', $data['infringing_urls']))));
        $items = $this->itemsIn($urls);

        $message = implode("\n", array_filter([
            'COPYRIGHT NOTICE (DMCA)',
            'From: '.$data['name'].($data['company'] ? ' ('.$data['company'].')' : '').' – '.($data['role'] === 'owner' ? 'copyright owner' : 'authorized agent of the owner'),
            'Email: '.$data['email'].($data['phone'] ? ' · Phone: '.$data['phone'] : ''),
            'Address: '.preg_replace('/\s*\R\s*/', ', ', $data['address']),
            '',
            'Copyrighted work: '.$data['work'],
            $data['original_url'] ? 'Original / proof of ownership: '.$data['original_url'] : null,
            '',
            'Material on this site:',
            ...array_map(fn ($u) => ' - '.$u, $urls),
            '',
            'Good-faith statement confirmed: yes',
            'Accuracy and authority statement (under penalty of perjury) confirmed: yes',
            'Electronic signature: '.$data['signature'],
            'Matched items: '.($items->isEmpty() ? 'none found automatically – check the URLs' : $items->pluck('title')->implode(', ')),
        ], fn ($line) => $line !== null));

        ContactMessage::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'subject' => 'Copyright notice (DMCA): '.Str::limit($data['work'], 120),
            'message' => $message,
            'ip_hash' => Download::hashIp($request->ip()),
        ]);

        foreach ($items as $item) {
            Report::create([
                'item_id' => $item->id,
                'type' => 'dmca',
                'name' => $data['name'],
                'email' => $data['email'],
                'message' => Str::limit($message, 5000),
            ]);
        }

        Notifier::admin('admin_contact_message', [
            'name' => $data['name'],
            'email' => $data['email'],
            'subject' => 'Copyright notice (DMCA)',
            'message' => $message,
        ]);

        return redirect()->route('copyright.create')->with('status',
            'Thanks, your copyright notice was received. We review notices promptly, normally within 2 business days, and will contact you at '.$data['email'].' if we need more information.');
    }

    /** Items of this site named in the listed URLs (/download/{slug}...). */
    private function itemsIn(array $urls)
    {
        $host = parse_url(url('/'), PHP_URL_HOST);
        $slugs = [];
        foreach ($urls as $u) {
            $parts = parse_url($u);
            if (($parts['host'] ?? $host) !== $host) {
                continue;
            }
            if (preg_match('~^/download/([^/?#]+)~', $parts['path'] ?? '', $m)) {
                $slugs[] = $m[1];
            }
        }

        return $slugs ? Item::whereIn('slug', array_unique($slugs))->get() : collect();
    }
}
