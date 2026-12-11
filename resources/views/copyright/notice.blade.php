<x-layout title="Submit a copyright notice" description="Report material on MakerDownloads.com that you believe infringes your copyright or license.">
    @include('partials.breadcrumbs', ['crumbs' => ['DMCA Policy' => route('pages.show', 'dmca'), 'Copyright notice' => null]])
    <h1 class="font-display text-4xl font-bold">Submit a copyright notice</h1>
    <p class="mt-2 max-w-[70ch] text-muted">
        If you own the copyright in a file or image on this site, or are authorized to act for the owner, and believe it is used
        without permission or outside its license, use this form. It collects everything a valid notice under the
        Digital Millennium Copyright Act (DMCA) needs. Read our <a href="{{ route('pages.show', 'dmca') }}" class="text-ink underline">DMCA Policy</a> first.
    </p>

    @if (session('status'))
        <p class="mt-5 max-w-3xl rounded-md border border-brand/40 bg-brand/10 px-4 py-3" role="status">{{ session('status') }}</p>
    @endif

    <form method="post" action="{{ route('copyright.store') }}" class="panel mt-6 max-w-3xl space-y-6 p-5 sm:p-6" novalidate>
        @csrf
        @if ($errors->any())
            <div class="rounded-md border border-red-500/40 bg-red-500/10 px-4 py-3 text-sm" role="alert">
                <p class="font-semibold">Please fix the following:</p>
                <ul class="mt-1 list-disc pl-5">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        <fieldset class="space-y-4">
            <legend class="font-display text-lg font-semibold">1. About you</legend>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="name" class="mb-1 block text-sm font-medium">Full legal name</label>
                    <input id="name" name="name" value="{{ old('name') }}" required maxlength="120" autocomplete="name" class="field">
                </div>
                <div>
                    <label for="company" class="mb-1 block text-sm font-medium">Company <span class="font-normal text-muted">(optional)</span></label>
                    <input id="company" name="company" value="{{ old('company') }}" maxlength="160" autocomplete="organization" class="field">
                </div>
                <div>
                    <label for="email" class="mb-1 block text-sm font-medium">Email</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" required maxlength="190" autocomplete="email" class="field">
                </div>
                <div>
                    <label for="phone" class="mb-1 block text-sm font-medium">Phone <span class="font-normal text-muted">(optional)</span></label>
                    <input id="phone" name="phone" value="{{ old('phone') }}" maxlength="40" autocomplete="tel" class="field">
                </div>
            </div>
            <div>
                <label for="address" class="mb-1 block text-sm font-medium">Postal address</label>
                <textarea id="address" name="address" rows="2" required maxlength="500" autocomplete="street-address" class="field">{{ old('address') }}</textarea>
            </div>
            <div class="space-y-1.5 text-sm">
                <p class="font-medium">You are</p>
                <label class="flex items-center gap-2"><input type="radio" name="role" value="owner" @checked(old('role', 'owner') === 'owner') class="accent-[var(--c-brand)]"> the copyright owner</label>
                <label class="flex items-center gap-2"><input type="radio" name="role" value="agent" @checked(old('role') === 'agent') class="accent-[var(--c-brand)]"> authorized to act on the owner's behalf</label>
            </div>
        </fieldset>

        <fieldset class="space-y-4">
            <legend class="font-display text-lg font-semibold">2. The work and where it appears</legend>
            <div>
                <label for="work" class="mb-1 block text-sm font-medium">Describe the copyrighted work</label>
                <textarea id="work" name="work" rows="3" required maxlength="3000" class="field" placeholder="e.g. My 'Goblin Warband' miniature STL set, first published on my Patreon in March">{{ old('work') }}</textarea>
            </div>
            <div>
                <label for="original_url" class="mb-1 block text-sm font-medium">Where the original can be seen <span class="font-normal text-muted">(optional, helps us verify)</span></label>
                <input id="original_url" type="url" name="original_url" value="{{ old('original_url') }}" maxlength="500" class="field" placeholder="https://">
            </div>
            <div>
                <label for="infringing_urls" class="mb-1 block text-sm font-medium">Page(s) on this site with the material</label>
                <textarea id="infringing_urls" name="infringing_urls" rows="3" required maxlength="5000" class="field" placeholder="One address per line, e.g. https://makerdownloads.com/download/...">{{ old('infringing_urls', $prefill) }}</textarea>
            </div>
        </fieldset>

        <fieldset class="space-y-3">
            <legend class="font-display text-lg font-semibold">3. Statements and signature</legend>
            <label class="flex gap-3 text-sm">
                <input type="checkbox" name="good_faith" value="1" @checked(old('good_faith')) class="mt-1 accent-[var(--c-brand)]">
                <span>I have a good-faith belief that use of the material in the manner complained of is not authorized by the copyright owner, its agent, or the law.</span>
            </label>
            <label class="flex gap-3 text-sm">
                <input type="checkbox" name="accuracy" value="1" @checked(old('accuracy')) class="mt-1 accent-[var(--c-brand)]">
                <span>The information in this notice is accurate, and under penalty of perjury, I am the owner, or authorized to act on behalf of the owner, of an exclusive right that is allegedly infringed.</span>
            </label>
            <div class="max-w-md">
                <label for="signature" class="mb-1 block text-sm font-medium">Electronic signature <span class="font-normal text-muted">(type your full legal name)</span></label>
                <input id="signature" name="signature" value="{{ old('signature') }}" required maxlength="120" class="field">
            </div>
            <p class="text-xs text-muted">Knowingly misrepresenting that material is infringing may make you liable for damages, including costs and attorneys' fees (17 U.S.C. § 512(f)). If you are unsure whether material infringes, consider consulting a lawyer first.</p>
        </fieldset>

        <div class="hidden" aria-hidden="true"><label>Website <input name="website" tabindex="-1" autocomplete="off"></label></div>
        <x-captcha/>
        <div class="flex justify-end">
            <button class="rounded-md bg-brand px-5 py-2.5 font-semibold text-brand-ink">Submit notice</button>
        </div>
    </form>
</x-layout>
