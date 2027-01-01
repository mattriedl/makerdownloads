<a href="{{ route('tools.show', $slug) }}" class="panel flex gap-3 p-4 hover:border-brand">
    <span class="grid size-10 shrink-0 place-items-center rounded-md bg-brand-soft text-brand"><x-ui-icon :name="$tool['icon']" class="size-5"/></span>
    <span>
        <span class="block font-display text-lg font-semibold">{{ $tool['title'] }}</span>
        <span class="block text-sm text-muted">{{ $tool['summary'] }}</span>
    </span>
</a>
