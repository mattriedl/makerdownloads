<?php

use App\Jobs\PingIndexNow;
use App\Models\Category;
use App\Models\Item;
use App\Models\ItemLink;
use App\Support\Images;
use App\Support\SeoText;
use App\Support\SiteData;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * makerdownloads.com (Dec 31, 2026): sort cut files into the new Laser Cut Files category.
 *
 * A review of every item (drafts and scheduled ones too) found the laser and craft cut-file packs
 * still filed under Graphics & Icons (Laser Cut & Craft, silhouette clip art, layered letters) and
 * one draft under T-Shirt Designs. They move to the Laser Cut Files sub-category that fits, with
 * two new sub-categories for the packs no existing one fits (Gifts & Accessories; Toys, Games &
 * Models). Their text switches to the cut-file wording, but only where it is still the import's
 * own wording (hand edits are kept and logged). Three new laser items move between laser
 * sub-categories. The emptied Laser Cut & Craft and Illustrations & Clip Art sub-categories are
 * switched off and redirect to their new home.
 *
 * Also: one near-duplicate bundle is unpublished (made a draft, reversible) with a redirect to the
 * fuller copy; the Galleon gets a picture from its own folder instead of the Frigate's photo; and
 * a box whose files match another box is held back as a draft for a check.
 *
 * Only category, text, status and thumbnail fields change, with plain queries: slugs, counts,
 * ratings and dates stay. Each change happens only while the item is still as the review found it
 * (same title and category), so later admin edits win. Runs only on the makerdownloads.com install.
 */
return new class extends Migration
{
    /** item id => [title as reviewed, current category slug, target category slug] */
    private const MOVES = [
        85 => ['Decorative Rulers', 'laser-cut-craft', 'gifts-accessories'],
        88 => ['Christmas Alphabet', 'fonts-alphabets', 'frames-signs'],
        89 => ['Multilayer Laser Cut Letters', 'laser-cut-craft', 'frames-signs'],
        151 => ['3D Letters', 'laser-cut-craft', 'frames-signs'],
        152 => ['3D Numbers', 'laser-cut-craft', 'frames-signs'],
        153 => ['Ornaments', 'laser-cut-craft', 'mandalas-medallions'],
        156 => ['Beard Combs', 'laser-cut-craft', 'gifts-accessories'],
        157 => ['Bookmark', 'laser-cut-craft', 'gifts-accessories'],
        158 => ['Business Card Stand', 'laser-cut-craft', 'laser-cut-boxes'],
        159 => ['Camping Keychain', 'laser-cut-craft', 'gifts-accessories'],
        160 => ['Earrings', 'illustrations-art', 'gifts-accessories'],
        161 => ['Flexible Bracelets 01', 'laser-cut-craft', 'gifts-accessories'],
        162 => ['Flexible Bracelets 02', 'laser-cut-craft', 'gifts-accessories'],
        163 => ['Gift Card Holder 01', 'laser-cut-craft', 'laser-cut-boxes'],
        164 => ['Gift Card Holder 02', 'laser-cut-craft', 'laser-cut-boxes'],
        165 => ['Jewelry Organizer 01', 'laser-cut-craft', 'laser-cut-boxes'],
        166 => ['Jewelry Organizer 02', 'laser-cut-craft', 'laser-cut-boxes'],
        167 => ['Medal 01', 'laser-cut-craft', 'gifts-accessories'],
        168 => ['Medal 02', 'laser-cut-craft', 'gifts-accessories'],
        169 => ['Money Holder 01', 'laser-cut-craft', 'laser-cut-boxes'],
        170 => ['Money Holder 02', 'laser-cut-craft', 'laser-cut-boxes'],
        171 => ['Notebook Cover 01', 'laser-cut-craft', 'gifts-accessories'],
        172 => ['Notebook Cover 02', 'laser-cut-craft', 'gifts-accessories'],
        173 => ['Valentines Earrings', 'laser-cut-craft', 'gifts-accessories'],
        174 => ['Geometric Animals', 'illustrations-clip-art', 'animal-silhouettes'],
        175 => ['Birds', 'illustrations-clip-art', 'animal-silhouettes'],
        176 => ['Bugs', 'illustrations-clip-art', 'animal-silhouettes'],
        177 => ['Cats', 'illustrations-clip-art', 'animal-silhouettes'],
        178 => ['Dogs', 'illustrations-clip-art', 'animal-silhouettes'],
        179 => ['Horses', 'illustrations-clip-art', 'animal-silhouettes'],
        180 => ['Lion', 'illustrations-clip-art', 'animal-silhouettes'],
        181 => ['Base Numbers', 'fonts-alphabets', 'frames-signs'],
        182 => ['Boat', 'laser-cut-craft', 'toys-games-models'],
        183 => ['Dragster 3', 'laser-cut-craft', 'toys-games-models'],
        184 => ['Easy Rider', 'laser-cut-craft', 'toys-games-models'],
        185 => ['Laser Cut 3D Mandala Flower 1', 'laser-cut-craft', 'mandalas-medallions'],
        186 => ['Laser Cut 3D Mandala Flower 3', 'laser-cut-craft', 'mandalas-medallions'],
        187 => ['Laser Cut 3D Mandala Flower 2', 'laser-cut-craft', 'mandalas-medallions'],
        188 => ['Laser Cut 3D Mandala Flower Set 1', 'laser-cut-craft', 'mandalas-medallions'],
        189 => ['Laser Cut 3D Mandala Flower Set 2', 'laser-cut-craft', 'mandalas-medallions'],
        190 => ['Laser Cut 3D Mandala Flower Set 3', 'laser-cut-craft', 'mandalas-medallions'],
        203 => ['Wild Animals', 'illustrations-clip-art', 'animal-silhouettes'],
        204 => ['Arrows and Feathers', 'laser-cut-craft', 'pendants-symbols'],
        205 => ['Baby', 'laser-cut-craft', 'holidays-occasions'],
        206 => ['Boxes', 'laser-cut-craft', 'laser-cut-boxes'],
        207 => ['Cactus 3D', 'laser-cut-craft', 'nature-botanicals'],
        208 => ['Carriages', 'laser-cut-craft', 'toys-games-models'],
        209 => ['Christmas Keychain', 'laser-cut-craft', 'christmas-ornaments'],
        210 => ['Butterfly Laser Cut Bundle', 'laser-cut-craft', 'nature-botanicals'],
        223 => ['Celtic Trees', 'illustrations-clip-art', 'nature-botanicals'],
        224 => ['Christmas Bauble Ornaments', 'laser-cut-craft', 'christmas-ornaments'],
        225 => ['Christmas Ornaments Craft Files Bundle', 'laser-cut-craft', 'christmas-ornaments'],
        226 => ['Christmas Ornaments Set of 3', 'laser-cut-craft', 'christmas-ornaments'],
        227 => ['Christmas Tree Laser Cut Bundle', 'laser-cut-craft', 'christmas-ornaments'],
        228 => ['Christmas Pendants', 'laser-cut-craft', 'christmas-ornaments'],
        229 => ['Christmas Standing Decorations – Laser Cut Bundle', 'laser-cut-craft', 'christmas-ornaments'],
        230 => ['Laser Cut Landscape 3d Bundle', 'laser-cut-craft', 'layered-scenes-flowers'],
        243 => ['Christmas Trees', 'laser-cut-craft', 'christmas-ornaments'],
        244 => ['Multilayer Christmas Gnome Cut File', 'laser-cut-craft', 'christmas-ornaments'],
        245 => ['Multilayer Christmas Penguin Cut File', 'laser-cut-craft', 'christmas-ornaments'],
        246 => ['Varied Christmas', 'laser-cut-craft', 'christmas-ornaments'],
        247 => ['Colosseum Rome', 'laser-cut-craft', 'toys-games-models'],
        249 => ['Keychains Bundle', 'laser-cut-craft', 'gifts-accessories'],
        250 => ['Laser Cut Charms Set', 'laser-cut-craft', 'pendants-symbols'],
        263 => ['Didactical Games', 'laser-cut-craft', 'toys-games-models'],
        264 => ['Doll House 2', 'laser-cut-craft', 'toys-games-models'],
        265 => ['Dream Catcher 6', 'laser-cut-craft', 'pendants-symbols'],
        266 => ['Dream Catcher 4', 'laser-cut-craft', 'pendants-symbols'],
        267 => ['Dream Catcher 2', 'laser-cut-craft', 'pendants-symbols'],
        268 => ['Dream Catcher 3', 'laser-cut-craft', 'pendants-symbols'],
        269 => ['Laser Cut Lion Face 2', 'laser-cut-craft', 'layered-animals'],
        270 => ['Laser Cut Lion Face', 'laser-cut-craft', 'layered-animals'],
        283 => ['Dream Catcher', 'laser-cut-craft', 'pendants-symbols'],
        284 => ['Dream Catcher 9', 'laser-cut-craft', 'pendants-symbols'],
        285 => ['Dream Catcher 7', 'laser-cut-craft', 'pendants-symbols'],
        286 => ['Baby Mobile 01', 'laser-cut-craft', 'toys-games-models'],
        287 => ['Baby Mobile 02', 'laser-cut-craft', 'toys-games-models'],
        288 => ['Birth Announcement 01', 'laser-cut-craft', 'holidays-occasions'],
        289 => ['Laser Cut Lion Face 3', 'laser-cut-craft', 'layered-animals'],
        290 => ['Laser Cut Lion Face 4', 'laser-cut-craft', 'layered-animals'],
        303 => ['Birth Announcement 02', 'laser-cut-craft', 'holidays-occasions'],
        304 => ['Children Puzzle', 'laser-cut-craft', 'toys-games-models'],
        305 => ['Family Birthday 01', 'laser-cut-craft', 'holidays-occasions'],
        306 => ['Family Birthday 02', 'laser-cut-craft', 'holidays-occasions'],
        307 => ['Family Stand 01', 'laser-cut-craft', 'frames-signs'],
        308 => ['Family Stand 02', 'laser-cut-craft', 'frames-signs'],
        309 => ['Laser Cut Wood Mandala Set', 'laser-cut-craft', 'mandalas-medallions'],
        310 => ['Multilayer Mandala Laser Cut File', 'laser-cut-craft', 'mandalas-medallions'],
        323 => ['Family Tree 01', 'laser-cut-craft', 'frames-signs'],
        324 => ['Family Tree 02', 'laser-cut-craft', 'frames-signs'],
        325 => ['Fathers Day Signs', 'laser-cut-craft', 'holidays-occasions'],
        326 => ['Recipe of a Best Mom 01', 'laser-cut-craft', 'frames-signs'],
        327 => ['Recipe of a Best Mom 02', 'laser-cut-craft', 'frames-signs'],
        328 => ['Tik Tak Toe', 'laser-cut-craft', 'toys-games-models'],
        329 => ['Monstera Leaf Laser Cut Files', 'laser-cut-craft', 'nature-botanicals'],
        330 => ['Skull Tattoo Laser Cut', 'laser-cut-craft', 'pendants-symbols'],
        // Between laser sub-categories (new laser import).
        1173 => ['Christmas Ornament Layered Cut File', 'mandalas-medallions', 'christmas-ornaments'],
        1264 => ['Cinco de Mayo Icon Layered Cut File', 'layered-scenes-flowers', 'holidays-occasions'],
        1295 => ['Painted Halloween Pumpkin Faces Layered Cut File', 'layered-scenes-flowers', 'holidays-occasions'],
    ];

    /** New sub-categories of Laser Cut Files: slug => name. */
    private const NEW_SUBS = [
        'gifts-accessories' => 'Gifts & Accessories',
        'toys-games-models' => 'Toys, Games & Models',
    ];

    /** Emptied sub-categories: slug => where their page now redirects. */
    private const RETIRE = [
        'laser-cut-craft' => '/category/laser-cut-files',
        'illustrations-clip-art' => '/category/graphics-icons',
    ];

    /** Near-duplicate: [id, title, kept id, kept title]. Board Game Bundle's files are all in the CGTrader bundle. */
    private const DUPLICATE = [130, 'Board Game Bundle - Complete Pack', 149, 'CGTrader Tabletop Bundle'];

    /** Held back for a check: same preview picture and the same drawings as Simple Open Box (#2848). */
    private const HOLD = [2873, 'Universal Box with Lid'];

    /** Wrong picture (the Frigate's photo): id, title, picture in its own folder to use instead. */
    private const PICTURE = [294, 'Galleon from Printed Scenery', 'galleon reference.png'];

    public array $log = ['moved' => [], 'text_kept' => [], 'skipped' => []];

    public function up(): void
    {
        if (parse_url((string) config('app.url'), PHP_URL_HOST) !== 'makerdownloads.com') {
            return;
        }

        $cats = DB::table('categories')->get(['id', 'slug', 'name', 'parent_id'])->keyBy('slug');
        $laser = $cats['laser-cut-files'] ?? null;
        if (! $laser) {
            Log::warning('sort_laser_cut_files: no laser-cut-files category, nothing done');

            return;
        }

        // New sub-categories, after the existing ones.
        $sort = (int) DB::table('categories')->where('parent_id', $laser->id)->max('sort_order');
        foreach (self::NEW_SUBS as $slug => $name) {
            if (! isset($cats[$slug])) {
                Category::create(['parent_id' => $laser->id, 'name' => $name, 'slug' => $slug, 'sort_order' => ++$sort, 'is_active' => true]);
            }
        }
        $cats = DB::table('categories')->get(['id', 'slug', 'name', 'parent_id'])->keyBy('slug');
        $site = (string) setting('site_name', 'Maker Downloads');
        $touched = [];
        $urls = [];

        foreach (self::MOVES as $id => [$title, $from, $to]) {
            $item = Item::find($id);
            if (! $item || $item->title !== $title || ! isset($cats[$from], $cats[$to]) || $item->category_id !== $cats[$from]->id) {
                $this->log['skipped'][$id] = $title;

                continue;
            }
            $oldSub = $cats[$from]->name;
            $newSub = $cats[$to]->name;
            $fromLaser = $cats[$from]->parent_id === $laser->id;
            $update = ['category_id' => $cats[$to]->id];

            $desc = (string) $item->description;
            if ($fromLaser) {
                // Already cut-file text: only the collection name changes.
                $new = str_replace('from our '.e($oldSub).' collection', 'from our '.e($newSub).' collection', $desc);
                if ($new !== $desc) {
                    $update['description'] = $new;
                }
            } else {
                $update += $this->cutFileText($item, $newSub, $site);
            }

            DB::table('items')->where('id', $id)->update($update);   // updated_at left alone on purpose
            $this->log['moved'][$id] = "{$title}: {$oldSub} -> {$newSub}";
            $touched[$from] = $touched[$to] = true;
            if ($this->isLive($item)) {
                $urls[] = url('/download/'.$item->slug);
            }
        }

        // Retire the emptied sub-categories (only when nothing is left in them).
        foreach (self::RETIRE as $slug => $target) {
            if (isset($cats[$slug]) && ! DB::table('items')->where('category_id', $cats[$slug]->id)->exists()) {
                DB::table('categories')->where('id', $cats[$slug]->id)->update(['is_active' => false]);
                DB::table('redirects')->updateOrInsert(['from_path' => '/category/'.$slug],
                    ['to_url' => $target, 'status_code' => 301, 'created_at' => now(), 'updated_at' => now()]);
                $touched[$slug] = true;
            }
        }

        // Near-duplicate bundle: unpublish it (draft, reversible) and send its page to the fuller copy.
        [$dupId, $dupTitle, $keepId, $keepTitle] = self::DUPLICATE;
        $dup = Item::find($dupId);
        $keep = Item::find($keepId);
        if ($dup && $keep && $dup->title === $dupTitle && $keep->title === $keepTitle && $dup->status === 'published' && $keep->status === 'published') {
            DB::table('items')->where('id', $dupId)->update(['status' => 'draft']);
            DB::table('redirects')->updateOrInsert(['from_path' => '/download/'.$dup->slug],
                ['to_url' => '/download/'.$keep->slug, 'status_code' => 301, 'created_at' => now(), 'updated_at' => now()]);
            $this->log['unpublished_duplicate'] = "{$dupTitle} (#{$dupId}) -> {$keepTitle} (#{$keepId})";
            $touched[$cats->firstWhere('id', $dup->category_id)?->slug ?? ''] = true;
        }

        // Box with the same drawings as another: hold it back as a draft for a check.
        [$holdId, $holdTitle] = self::HOLD;
        $hold = Item::find($holdId);
        if ($hold && $hold->title === $holdTitle && $hold->status === 'scheduled') {
            DB::table('items')->where('id', $holdId)->update(['status' => 'draft']);
            $this->log['held'] = "{$holdTitle} (#{$holdId}), was scheduled for ".$hold->published_at;
        }

        // Galleon: its own reference picture instead of the Frigate's photo.
        [$picId, $picTitle, $picName] = self::PICTURE;
        $pic = Item::find($picId);
        if ($pic && $pic->title === $picTitle) {
            $this->log['picture'] = $this->pictureFromFolder($pic, $picName) ?? 'not found';
        }

        $ids = DB::table('categories')->whereIn('slug', array_keys(array_filter($touched)))->pluck('id')->all();
        $ids = array_merge($ids, DB::table('categories')->whereIn('id', $ids)->whereNotNull('parent_id')->pluck('parent_id')->all());
        Category::whereIn('id', array_unique($ids))->get()->each->refreshItemsCount();

        Log::info('sort_laser_cut_files: '.count($this->log['moved']).' items moved', $this->log);

        SiteData::flush();
        foreach (['home_page_v2', 'sidebar_popular', 'sitemap_index', 'sitemap_categories', 'sitemap_items_1', 'sitemap_items_2'] as $key) {
            Cache::forget($key);
        }
        $urls[] = url('/category/laser-cut-files');
        foreach (array_chunk(array_values(array_unique($urls)), 500) as $chunk) {
            PingIndexNow::dispatch($chunk);
        }
    }

    public function down(): void
    {
        // Categories and items are editable in the admin; nothing to undo automatically.
    }

    private function isLive(Item $item): bool
    {
        return in_array($item->status, ['published', 'scheduled'], true) && $item->published_at && now()->gte($item->published_at);
    }

    /**
     * Cut-file wording for a pack that had the graphics (or print design) template text. Each field
     * changes only while it still reads as the import wrote it.
     *
     * @return array<string, string>
     */
    private function cutFileText(Item $item, string $sub, string $site): array
    {
        $out = [];
        $title = $item->title;
        $fmt = trim((string) $item->file_type) ?: 'the original files';
        $names = array_map('trim', explode(',', strtoupper($fmt)));
        $desc = (string) $item->description;

        $intro = '#<p><strong>(.*?)</strong> is a (?:graphics pack|print-ready design pack) from our [^<]*? collection\. (It (?:contains|comes as) [^<]*?)(?: for t-shirts[^<]*?)?\.</p>#u';
        if (preg_match($intro, $desc, $m)) {
            $desc = str_replace($m[0], "<p><strong>{$m[1]}</strong> is a cut file pack from our ".e($sub)." collection, for laser cutters and cutting machines. {$m[2]}.</p>", $desc);
            $use = 'Open the files in your laser software and set the lines to cut or engrave.';
            if (in_array('SVG', $names, true)) {
                $use .= ' Cricut and Silhouette: upload the SVG'.(in_array('DXF', $names, true) ? ' (Silhouette Basic Edition: use the DXF)' : '').' and check the size after upload.';
            } elseif (in_array('DXF', $names, true)) {
                $use .= ' The DXF opens in LightBurn, RDWorks and most CAD and cutting software.';
            }
            if (in_array('CDR', $names, true)) {
                $use .= ' CorelDRAW users can open the CDR file directly.';
            }
            $use .= ' Measure your material and cut a test piece from scrap first, so parts that slot together fit your sheet.';
            $desc = preg_replace('#(<h2>How to use it</h2><p>)[^<]*(</p>)#u', '${1}'.e($use).'${2}', $desc, 1);
            $out['description'] = $desc;
            $out['short_description'] = Str::limit("{$title}: free laser cut files ({$fmt}) for laser cutters and cutting machines.", 300, '…');
        } else {
            $this->log['text_kept'][$item->id] = $title;
        }

        if (preg_match('/ – (Free Graphics|T-Shirt Design Files)$/u', (string) $item->seo_title)) {
            $suffix = ' – Free Laser Cut Files';
            $out['seo_title'] = Str::limit(trim(Str::limit($title, 70 - mb_strlen($suffix), '')).$suffix, 70, '');
        }
        if (str_starts_with((string) $item->seo_description, 'Download '.Str::limit($title, 60, ''))) {
            $three = implode(', ', array_slice($names, 0, 3));
            $out['seo_description'] = SeoText::fit("Download {$title}, free laser cut files in {$three} format for laser cutters and cutting machines. Ready for wood, acrylic and paper projects.", $site);
        }

        return $out;
    }

    /** Make a 600x600 thumbnail from a picture in the item's own library folder. */
    private function pictureFromFolder(Item $item, string $name): ?string
    {
        $link = ItemLink::where('item_id', $item->id)->where('type', ItemLink::TYPE_FOLDER)->where('is_active', true)->orderBy('sort_order')->first();
        if (! $link) {
            return null;
        }
        $file = collect($link->folderFiles())->filter(fn ($rel) => strtolower(basename($rel)) === $name)->keys()->first();
        if (! $file || ! ($src = @imagecreatefromstring((string) file_get_contents($file)))) {
            return null;
        }
        $w = imagesx($src);
        $h = imagesy($src);
        $size = 600;
        $canvas = imagecreatetruecolor($size, $size);
        imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255));
        $s = min(($size - 24) / $w, ($size - 24) / $h, 1.0);
        $nw = (int) round($w * $s);
        $nh = (int) round($h * $s);
        imagecopyresampled($canvas, $src, (int) (($size - $nw) / 2), (int) (($size - $nh) / 2), 0, 0, $nw, $nh, $w, $h);
        ob_start();
        imagewebp($canvas, null, 86);
        $data = ob_get_clean();
        $path = 'items/library/'.$item->slug.'-'.substr(md5($data), 0, 8).'.webp';
        Storage::disk('public')->put($path, $data);
        $old = $item->thumbnail;
        $item->forceFill(['thumbnail' => $path])->saveQuietly();
        Images::forget($old);

        return "{$old} -> {$path}";
    }
};
