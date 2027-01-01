<x-layout title="Free Maker Tools – File Converters and Stencil Maker"
          description="Free tools for makers: convert PNG to SVG or DXF, SVG to DXF or PNG, change image DPI, and turn photos into layered stencils, right in your web browser.">
    @include('partials.breadcrumbs', ['crumbs' => ['Free tools' => null]])
    <h1 class="font-display text-4xl font-bold">Free maker tools</h1>
    <div class="prose-site mt-3">
        <p>Got a design in the wrong format for your machine? These tools turn it into the file your cutter, laser, CNC router or printer needs. They're free, and they run right in your browser, so your files never leave your device.</p>
    </div>
    @foreach (collect($tools)->groupBy('group', preserveKeys: true) as $group => $items)
        <section class="mt-8" aria-label="{{ $group }}">
            <h2 class="section-title text-2xl">{{ $group }}</h2>
            <div class="mt-3 grid gap-3 sm:grid-cols-2">
                @foreach ($items as $slug => $tool)
                    @include('tools.partials.card', ['slug' => $slug, 'tool' => $tool])
                @endforeach
            </div>
        </section>
    @endforeach
    <div class="prose-site mt-10">
        <h2>Need something to make?</h2>
        <p>Browse free <a href="{{ route('categories.show', 'laser-cut-files') }}">laser cut files</a>, <a href="{{ route('categories.show', 'cnc-models') }}">CNC models</a>, <a href="{{ route('categories.show', 't-shirt-designs') }}">T-shirt designs</a> and <a href="{{ route('categories.show', 'tabletop-miniatures') }}">3D printable miniatures</a>. If a pack comes in the wrong format, the converters above can usually fix that in a minute.</p>
    </div>
</x-layout>
