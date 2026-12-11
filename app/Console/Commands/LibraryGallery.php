<?php

namespace App\Console\Commands;

use App\Models\Item;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Fuller image galleries for library items (see tools/library/make_gallery.py).
 *
 *   php artisan library:gallery --export     list published items and their folders for the tool
 *   python3 tools/library/make_gallery.py    render up to 24 images per item into /srv/library/__gallery
 *   php artisan library:gallery              replace each item's images with its new gallery
 */
class LibraryGallery extends Command
{
    protected $signature = 'library:gallery
        {--export : Write the item list for make_gallery.py instead of attaching}
        {--slug=* : Only these items}
        {--dir=/srv/library/__gallery : Folder the tool wrote to}
        {--list=/tmp/gallery-items.json : Item list for the tool}';

    protected $description = 'Export items for, or attach images from, the library gallery tool';

    public function handle(): int
    {
        $items = Item::published()->with('links')
            ->when($this->option('slug'), fn ($q, $slugs) => $q->whereIn('slug', $slugs))
            ->get();

        return $this->option('export') ? $this->export($items) : $this->attach($items);
    }

    private function export($items): int
    {
        $out = [];
        foreach ($items as $item) {
            $whole = $item->links->filter(fn ($l) => $l->isFolder() && ! $l->formats);
            if ($whole->isEmpty()) {
                continue;
            }
            $out[] = [
                'id' => $item->id,
                'slug' => $item->slug,
                'paths' => $whole->pluck('file_path')->values(),
                'exclude' => $whole->first()->exclude_paths,
            ];
        }
        file_put_contents($this->option('list'), json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        $this->info(count($out).' items written to '.$this->option('list'));

        return self::SUCCESS;
    }

    private function attach($items): int
    {
        $disk = Storage::disk('public');
        $done = 0;
        foreach ($items as $item) {
            $dir = rtrim($this->option('dir'), '/').'/'.$item->slug;
            $manifest = json_decode((string) @file_get_contents("{$dir}/manifest.json"), true);
            if (! is_array($manifest) || $manifest === []) {
                continue;
            }

            $old = $item->screenshots()->pluck('path')->all();
            $item->screenshots()->delete();
            foreach (array_values($manifest) as $i => $shot) {
                $file = "{$dir}/{$shot['file']}";
                if (! is_file($file)) {
                    continue;
                }
                // Content-hashed names: a changed image gets a new address, so no cache shows the old one.
                $path = 'screenshots/gallery/'.$item->slug.'-'.($i + 1).'-'.substr(md5_file($file), 0, 8).'.webp';
                $disk->put($path, file_get_contents($file));
                $item->screenshots()->create(['path' => $path, 'caption' => $shot['caption'] ?: null, 'sort_order' => $i + 1]);
            }
            foreach (array_diff($old, $item->screenshots()->pluck('path')->all()) as $gone) {
                if (str_starts_with($gone, 'screenshots/')) {
                    $disk->delete($gone);
                }
            }
            $item->touch();
            $done++;
            $this->line(sprintf('%-40s %d images', $item->slug, count($manifest)));
        }
        $this->info("{$done} items updated");

        return self::SUCCESS;
    }
}
