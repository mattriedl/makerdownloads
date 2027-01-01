<?php

use App\Support\SeoText;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Site audit (Jan 1): categories had no description, so every category page used the site's default
 * meta description. Sets one (150–160 chars, examples taken from the items actually in each category)
 * only where the admin hasn't written one. Also re-fits item meta descriptions that fell short of 150
 * characters, drops the "Updated regularly." filler (not true of a single download) and fixes one
 * description that cut the item's name off mid-word.
 */
return new class extends Migration
{
    private const DESCRIPTIONS = [
        'tabletop-miniatures' => 'Free 3D-printable STL miniatures and terrain for tabletop games: heroes, monsters, sci-fi troops, dungeon tiles and props for resin and FDM 3D printers.',
        'fantasy-heroes-npcs' => 'Free STL fantasy hero and NPC miniatures for D&D and tabletop RPGs: warriors, wizards, adventurers, guards and townsfolk, ready for resin or FDM printing.',
        'terrain-scenery' => 'Free STL terrain and scenery for tabletop games: castles, crypts, cemeteries, dungeon tiles and trees to print for your D&D table, wargames and dioramas.',
        'bases' => 'Free STL miniature bases for tabletop games, ready to 3D print in resin or on an FDM printer for your D&D figures, wargame armies and display models at home.',
        'vehicles-mechs' => 'Free STL vehicles and mechs for tabletop games and dioramas: giant mechs, tanks, coaches and other war machines, ready to print in resin or on an FDM printer.',
        'sci-fi' => 'Free STL sci-fi miniatures for tabletop wargames and RPGs: troopers, cyberpunk characters and heroines to 3D print in resin or FDM for your sci-fi battles.',
        'monsters-creatures' => 'Free STL monster and creature miniatures for D&D and tabletop games: dragons, demons, werewolves, goblins and skeletons to print on resin or FDM printers.',
        'sci-fi-modern' => 'Free STL modern and sci-fi miniatures for skirmish games, wargames and RPGs, ready to 3D print in resin or on an FDM printer and paint for your table.',
        'animals-dinosaurs' => 'Free STL animal and dinosaur miniatures for tabletop games, dioramas and display shelves, ready to 3D print in resin or on an FDM printer and paint at home.',
        'props-accessories' => 'Free STL props and accessories for tabletop terrain, such as barrels and dungeon dressing, to 3D print in resin or FDM for D&D scenes, wargames and dioramas.',
        'buildings-villages' => 'Free STL buildings and village terrain for tabletop games, such as bell towers, to 3D print in resin or FDM for fantasy towns, wargame tables and dioramas.',
        'sci-fi-terrain' => 'Free STL sci-fi terrain, such as colony base modules, to 3D print in resin or on an FDM printer for your sci-fi skirmish games, wargame tables and dioramas.',
        't-shirt-designs' => 'Free T-shirt designs and print-ready graphics for shirts, hoodies, mugs and tote bags, with files for screen printing, DTF, vinyl and sublimation projects.',
        'vintage-retro' => 'Free vintage and retro T-shirt designs: motorcycles, hot rods, butterflies, retro florals and classic art prints in print-ready files for shirts and merch.',
        'illustrations-art' => 'Free illustrated T-shirt designs and art: illustration bundles, Wild West artwork and decorative phrases in print-ready files for shirts, posters and merch.',
        'holidays' => "Free holiday T-shirt designs for Christmas, Valentine's Day and St Patrick's Day, in print-ready files for shirts, mugs, cards and seasonal gift projects.",
        'jobs-hobbies' => 'Free T-shirt designs for jobs and hobbies: coffee lovers, live music, microphones and ballet dancers, in print-ready files for shirts, mugs and merch.',
        'sports-outdoors' => 'Free sports and outdoors T-shirt designs: surfing, yoga, camping, campfires and vintage football graphics in print-ready files for shirts and hoodies.',
        'places-culture' => 'Free T-shirt designs inspired by places and culture, such as street art and the American flag, in print-ready files for shirts, hoodies and souvenirs.',
        'mandala-patterns' => 'Free mandala and pattern T-shirt designs in print-ready files for shirts, hoodies, mugs and tote bags, for screen printing, DTF, vinyl and sublimation.',
        'animals-pets' => 'Free animal T-shirt designs: lions, tigers, wolves, cats, octopuses, turtles and panthers in print-ready files for shirts, mugs, tote bags and animal gifts.',
        'family-occasions' => 'Free family and occasion T-shirt designs in print-ready files for birthdays, celebrations and matching family shirts, mugs, tote bags and gift projects.',
        'skulls-gothic' => 'Free skull and gothic T-shirt designs: sugar skulls, the grim reaper, ravens, devils and skeletons in print-ready files for shirts, hoodies and patches.',
        'nature-floral' => 'Free nature and floral T-shirt designs: roses, lotus flowers, mushrooms, cacti, ocean waves and hummingbirds in print-ready files for shirts and gifts.',
        'abstract-tribal' => 'Free abstract and tribal T-shirt designs: tribal wolves, dragons and wings, mandalas, geometric hearts and line art in print-ready files for shirts and merch.',
        'fantasy-sci-fi' => 'Free fantasy and sci-fi T-shirt designs: dragons, griffins, a phoenix, Medusa, samurai, astronauts and rockets in print-ready files for shirts and hoodies.',
        'vehicles-travel' => 'Free vehicle and travel T-shirt designs: motorcycles, steam trains, hot air balloons, lighthouses and nautical art in print-ready files for shirts and merch.',
        'food-funny' => 'Free food and funny T-shirt designs: donuts, hamburgers, penguins, a roaring dinosaur and cartoon characters in print-ready files for shirts and mugs.',
        'badges-symbols' => 'Free badge and symbol T-shirt designs: winged crosses, angel wings, peace signs and starburst badges in print-ready files for shirts, patches and merch.',
        'graphics-icons' => 'Free icon packs and emoji in SVG, PNG, PDF and EPS: line, duotone and filled icons plus flat and 3D emoji for websites, apps, print and presentations.',
        '3d-emoji' => 'Free 3D emoji packs: smileys, animals, food, travel, objects and symbols as transparent PNG images for websites, apps, stickers, slides and social posts.',
        'flat-emoji' => 'Free flat emoji packs in SVG, PNG, PDF and EPS: smileys, animals, food, travel, objects and symbols in full colour for websites, apps, stickers and print.',
        'filled-icons' => 'Free filled (solid) icon packs in SVG, PNG, PDF and EPS: business, devices, maps, media and finance icons for websites, apps, print and presentations.',
        'line-icons' => 'Free line (outline) icon packs in SVG, PNG, PDF and EPS: weather, food, travel, devices, money and more, themed sets for websites, apps and print projects.',
        'duotone-icons' => 'Free duotone icon packs in SVG, PNG, PDF and EPS: maps, commerce, nature, health, office and everyday objects for websites, apps, slides and print work.',
        'cnc-models' => 'Free CNC relief models in STL for routers and carving machines: headboards, capitals, corbels, jewelry and decor, ready for Aspire, Carveco and ArtCAM.',
        'headboards-bed-decor' => 'Free CNC headboard and bed decor models in STL: carved onlays, crests and ornamental panels for furniture makers, ready for Aspire, Carveco and ArtCAM.',
        'capitals-corbels' => 'Free CNC capital, corbel and finial models in STL: classic column capitals, brackets and ornamental corbels to carve in wood, ready for Aspire and Carveco.',
        'jewelry' => 'Free 3D jewelry relief models in STL: rings, pendants, signet rings and medallions for CNC carving, wax milling and 3D printing, ready to scale for casting.',
        'laser-cut-files' => 'Free laser cut files in SVG, DXF and more: layered designs, mandalas, ornaments, signs and finger-joint boxes for laser cutters, Cricut and Silhouette.',
        'layered-animals' => 'Free layered animal cut files in SVG, DXF and more: multi-layer lions, bears, dogs, owls and hippos in wood or paper for laser cutters, Cricut and Silhouette.',
        'mandalas-medallions' => 'Free mandala and medallion cut files in SVG, DXF and more: single and layered mandalas for laser cutting, Cricut, paper craft and wall decor projects.',
        'layered-scenes-flowers' => 'Free layered scene and flower cut files in SVG, DXF and more: 3D landscapes, a mushroom house and flowers for laser cutters, Cricut and paper crafting.',
        'christmas-ornaments' => 'Free Christmas cut files in SVG, DXF and more: baubles, trees, gnomes, reindeer, keychains and standing decorations to laser cut from wood, acrylic or card.',
        'holidays-occasions' => "Free holiday and occasion cut files in SVG, DXF and more: Halloween, birth announcements, family birthdays and Father's Day signs for laser cutters and Cricut.",
        'animal-silhouettes' => 'Free animal silhouette cut files in SVG, DXF and more: cats, dogs, horses, birds, bugs and wild animals for laser cutting, vinyl decals, stencils and wall art.',
        'nature-botanicals' => 'Free nature and botanical cut files in SVG, DXF and more: ferns, trees, monstera leaves, butterflies, olive branches and cacti for laser cutters and Cricut.',
        'pendants-symbols' => 'Free pendant and symbol cut files in SVG, DXF and more: dream catchers, charms, triskeles, arrows and feathers for laser-cut jewelry, keychains and decor.',
        'frames-signs' => 'Free frame and sign cut files in SVG, DXF and more: family trees, 3D letters and numbers, Celtic frames and borders for laser cutting, engraving and wall decor.',
        'laser-cut-boxes' => 'Free laser-cut box plans in SVG and DXF: boxes, jewelry organizers, money and gift card holders and card stands, each drawn for the material thickness shown.',
        'gifts-accessories' => 'Free laser cut gift and accessory files in SVG, DXF and more: keychains, bookmarks, beard combs, bracelets, earrings and medals for laser cutters and Cricut.',
        'toys-games-models' => 'Free laser cut toy, game and model files in SVG, DXF and more: puzzles, tic-tac-toe, a doll house, baby mobiles, boats, carriages and the Colosseum to cut.',
        'alphabets-letters' => 'Free alphabet and letter cut files in SVG, DXF and more: mandala and abstract alphabets plus letters and numbers for laser cutting, Cricut, signs and gifts.',
    ];

    public function up(): void
    {
        foreach (self::DESCRIPTIONS as $slug => $text) {
            $cat = DB::table('categories')->where('slug', $slug)->first(['id', 'description', 'seo_description']);
            if (! $cat) {
                continue;
            }
            $set = [];
            if (trim((string) $cat->description) === '') {
                $set['description'] = $text;
            }
            if (trim((string) $cat->seo_description) === '') {
                $set['seo_description'] = $text;
            }
            if ($set) {
                DB::table('categories')->where('id', $cat->id)->update($set + ['updated_at' => now()]);
            }
        }

        $site = (string) setting('site_name', '');

        foreach (DB::table('items')->where('seo_description', 'like', '%3D pri, a 3D-printable%')->get(['id', 'title', 'seo_description']) as $item) {
            $fixed = SeoText::fit('Download '.$item->title.', a 3D-printable tabletop terrain set in STL format. Free to download.', $site);
            DB::table('items')->where('id', $item->id)->update(['seo_description' => $fixed]);
        }

        DB::table('items')->whereNotNull('seo_description')->orderBy('id')->chunkById(500, function ($items) use ($site) {
            foreach ($items as $item) {
                $old = (string) $item->seo_description;
                $new = trim(str_replace(' Updated regularly.', '', $old));
                if (mb_strlen($new) < SeoText::MIN) {
                    $new = SeoText::fit($new, $site);
                }
                if ($new !== $old) {
                    DB::table('items')->where('id', $item->id)->update(['seo_description' => $new]);
                }
            }
        }, 'id');
    }

    public function down(): void {}
};
