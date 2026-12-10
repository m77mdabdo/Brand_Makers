{{-- A seeded editorial page: about, our-process, privacy-policy,
     terms-and-conditions. Privacy and Terms deliberately share this one
     view — they are the same shape (a title and a body of prose), so a
     second template would be two files to keep in step for no gain. --}}
<x-layouts.public :seo-model="$page">
    <x-public.page-hero :title="$page->title" />

    <x-public.breadcrumbs :items="[
        __('site.nav.home') => lroute('home'),
        $page->title => null,
    ]" />

    @if (App\Support\ShippedImages::has('pages/'.$page->slug))
        <div class="wrap mt-8 max-w-5xl">
            <x-picture
                :key="'pages/'.$page->slug"
                :alt="__('site.media.pages/'.$page->slug)"
                sizes="(min-width: 1024px) 1024px, 100vw"
                :eager="true"
                class="aspect-[3/2] w-full rounded-3xl border border-line object-cover sm:aspect-[21/9]"
            />
        </div>
    @endif

    <article class="section pt-8">
        <div class="wrap max-w-3xl">
            {{-- Admin-authored HTML, sanitised on WRITE against the narrow
                 'article' allow-list — so nothing unvetted is stored, let
                 alone rendered. --}}
            <div class="prose-brand">{!! $page->body !!}</div>
        </div>
    </article>

    @if ($page->sections->isNotEmpty())
        <section class="section pt-0">
            <div class="wrap">
                <ul class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($page->sections as $section)
                        {{-- id = the section key, so a card on the home page
                             can open this exact one; :target outlines it
                             when it is arrived at. --}}
                        <li id="{{ $section->key }}" class="card flex h-full scroll-mt-28 flex-col target:ring-2 target:ring-orange-ink">
                            @if ($section->icon)
                                <span class="mb-4 flex h-12 w-12 items-center justify-center rounded-xl bg-petrol text-white" aria-hidden="true">
                                    <x-public.service-icon :name="$section->icon" />
                                </span>
                            @endif
                            <h2 class="text-lg font-extrabold">{{ $section->title }}</h2>
                            @if ($section->description)
                                <p class="mt-2 flex-1 text-sm text-muted-ink">{{ $section->description }}</p>
                            @endif

                            <ul class="mt-4 space-y-1.5 border-t border-line pt-4 text-sm">
                                @foreach (App\Support\SectionLinks::for($section->key) as $link)
                                    <li>
                                        <a href="{{ $link['url'] }}" class="font-bold text-orange-ink underline-offset-4 hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-petrol">{{ $link['label'] }}</a>
                                    </li>
                                @endforeach
                            </ul>
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endif

    <x-public.cta-band />
</x-layouts.public>
