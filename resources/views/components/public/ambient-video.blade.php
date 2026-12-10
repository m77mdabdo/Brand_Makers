@props(['name', 'label'])

{{--
    A short, silent loop that sets the mood of a section. It carries no
    information, so it never autoplays for anyone who asked for less
    motion, it starts only once it scrolls into view (preload="none"
    keeps it off the initial page weight), and a visible pause button
    satisfies WCAG 2.2.2 for anything that moves longer than 5 seconds.

    Two encodings: 480p for narrow screens, 720p for everything else.
    The poster is what reduced-motion visitors see, and what everyone
    sees until the first frame arrives.
--}}
<div
    {{ $attributes->class('relative overflow-hidden bg-petrol') }}
    x-data="{
        playing: false,
        reduced: window.matchMedia('(prefers-reduced-motion: reduce)').matches,
        play() { this.$refs.video.play().then(() => this.playing = true).catch(() => this.playing = false) },
        pause() { this.$refs.video.pause(); this.playing = false },
        toggle() { this.playing ? this.pause() : this.play() },
    }"
    x-init="if (! reduced) new IntersectionObserver((entries, observer) => {
        if (entries[0].isIntersecting) { observer.disconnect(); play() }
    }, { rootMargin: '200px' }).observe($el)"
>
    <video
        x-ref="video"
        class="h-full w-full object-cover"
        poster="{{ asset('videos/'.$name.'-poster.webp') }}"
        muted
        loop
        playsinline
        preload="none"
        aria-label="{{ $label }}"
    >
        <source src="{{ asset('videos/'.$name.'-480.mp4') }}" type="video/mp4" media="(max-width: 767px)">
        <source src="{{ asset('videos/'.$name.'-720.mp4') }}" type="video/mp4">
    </video>

    <button
        type="button"
        @click="toggle()"
        class="absolute bottom-4 end-4 flex h-11 w-11 items-center justify-center rounded-full bg-ink/70 text-white transition-colors hover:bg-ink focus:outline-none focus-visible:ring-2 focus-visible:ring-white"
    >
        <span class="sr-only" x-text="playing ? @js(__('site.video.pause')) : @js(__('site.video.play'))">{{ __('site.video.play') }}</span>
        <svg x-show="playing" x-cloak class="h-5 w-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M7 5h3v14H7zM14 5h3v14h-3z"/></svg>
        <svg x-show="!playing" class="h-5 w-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg>
    </button>
</div>
