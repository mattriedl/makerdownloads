<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\Tag;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** The site-wide lists: most downloaded, newest, top rated, a tag, and search results. */
class BrowseController extends Controller
{
    public function popular(): View
    {
        return $this->list('Most downloaded', 'The most downloaded files on the site, ranked by how often people grab them. Browse the favourites across every category and find something worth trying.', Item::published()->popular(), ranked: true);
    }

    public function latest(): View
    {
        return $this->list('New and updated', 'The newest downloads, newest first: recently added and updated files from every category. Check back often, because new items are added to the site regularly.', Item::published()->latest('published_at'));
    }

    public function topRated(): View
    {
        return $this->list('Top rated', 'Downloads ranked by the scores people give them after trying them. See the best-rated files across every category and pick a proven favourite to download.', Item::published()->topRated(), ranked: true);
    }

    public function tag(Tag $tag): View
    {
        $query = Item::published()->whereHas('tags', fn ($q) => $q->whereKey($tag->id))->popular();

        // Tag pages with only a couple of items are thin content: keep them out of search results.
        $name = mb_strlen($tag->name) <= 4 ? mb_strtoupper($tag->name) : ucfirst($tag->name);
        $intro = \App\Support\SeoText::fit("Free downloads that include {$name} files: every item on this site tagged {$name}, from every category, sorted with the most downloaded items listed first.");

        return $this->list($name.' downloads', $intro, $query, noindex: (clone $query)->count() < 3);
    }

    public function search(Request $request): View
    {
        $q = trim(mb_substr((string) $request->query('q'), 0, 100));

        $items = $q === ''
            ? null
            : Item::published()->with('category')->search($q)->popular()
                ->paginate((int) setting('items_per_page', 24))->withQueryString();

        return view('browse.search', ['q' => $q, 'items' => $items]);
    }

    private function list(string $title, ?string $intro, $query, bool $ranked = false, bool $noindex = false): View
    {
        $items = $query->with('category')->paginate((int) setting('items_per_page', 24));
        // Page 2+ of a list stays crawlable but is not a search landing page.
        $noindex = $noindex || $items->currentPage() > 1;

        return view('browse.list', compact('title', 'intro', 'items', 'ranked', 'noindex'));
    }
}
