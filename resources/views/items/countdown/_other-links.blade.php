@if ($links->count() > 1)
    <section class="text-sm" aria-labelledby="other-links">
        <h2 id="other-links" class="font-semibold">Other download options for this item</h2>
        <ul class="mt-2 flex flex-wrap gap-2">
            @foreach ($links->where('id', '!=', $link->id) as $other)
                <li><a href="{{ route('items.get', [$item, $other]) }}" rel="nofollow" class="btn-quiet">{{ $other->optionName() }}@if ($other->file_size) <span class="text-muted">{{ $other->file_size }}</span>@endif</a></li>
            @endforeach
        </ul>
    </section>
@endif
<p class="text-center text-sm">
    <a href="{{ route('items.show', $item) }}" class="text-muted hover:text-ink">Back to {{ $item->title }}</a>
</p>
