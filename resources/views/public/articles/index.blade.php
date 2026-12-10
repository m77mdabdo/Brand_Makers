<x-layouts.public :seo-title="__('site.articles.label')" :seo-description="__('site.articles.lead')">
    <x-public.page-hero
        :eyebrow="__('site.articles.eyebrow')"
        :title="__('site.articles.title')"
        :lead="__('site.articles.lead')"
    />

    <section class="section">
        <div class="wrap">
            @if ($articles->isEmpty())
                <p class="text-center text-muted-ink">{{ __('site.articles.empty') }}</p>
            @else
                <ul class="grid gap-5 md:grid-cols-2 lg:grid-cols-3">
                    @foreach ($articles as $article)
                        <li>
                            <a href="{{ lroute('articles.show', $article) }}" class="card flex h-full flex-col overflow-hidden focus:outline-none focus-visible:ring-2 focus-visible:ring-petrol">
                                <x-picture
                                    :key="'articles/'.$article->slug"
                                    :upload="$article->cover_image"
                                    :alt="__('site.media.articles/'.$article->slug)"
                                    sizes="(min-width: 1024px) 400px, (min-width: 768px) 50vw, 100vw"
                                    class="-mx-7 -mt-7 mb-6 aspect-[3/2] w-[calc(100%+3.5rem)] max-w-none object-cover"
                                />

                                <time class="text-xs font-bold uppercase tracking-wide text-muted-ink" datetime="{{ $article->published_at?->toDateString() }}">
                                    {{ $article->published_at?->translatedFormat('j F Y') }}
                                </time>

                                <h2 class="mt-2 text-lg font-extrabold">{{ $article->title }}</h2>

                                @if ($article->excerpt)
                                    <p class="mt-2 flex-1 text-sm text-muted-ink">{{ $article->excerpt }}</p>
                                @endif

                                <span class="mt-4 text-sm font-bold text-orange-ink">{{ __('site.articles.read_more') }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>

                <div class="mt-10">{{ $articles->links() }}</div>
            @endif
        </div>
    </section>
</x-layouts.public>
