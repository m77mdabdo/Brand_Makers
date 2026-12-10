@props([
    // Base name in public/videos/hero: {name}-1080.mp4, -720.mp4,
    // -portrait.mp4, -poster.webp, -portrait-poster.webp.
    'name' => 'kingdom',
])

@php
    /*
     * The film is a 20 s seamless loop of five scenes. Each entry is the
     * moment (in seconds) the scene becomes the main picture, so the place
     * name under the hero can follow the footage. The first scene also
     * covers the last half-second, where the loop fades back into it.
     */
    $scenes = [
        ['at' => 0.0, 'key' => 'heritage'],
        ['at' => 3.5, 'key' => 'alula'],
        ['at' => 7.5, 'key' => 'edge'],
        ['at' => 11.5, 'key' => 'jeddah'],
        ['at' => 15.5, 'key' => 'riyadh'],
        ['at' => 19.5, 'key' => 'heritage'],
    ];
    $base = 'videos/hero/'.$name;
@endphp

{{--
    The hero film: heritage to the future across the Kingdom, in five
    scenes.

    How it stays light and polite:
    - The still poster is a real <picture> (a portrait crop on phones), so
      it is what paints first and what anyone who asked for less motion
      keeps seeing. The video sits on top, invisible until it is actually
      playing, so there is never a flash between the two.
    - Three encodings: portrait 720x1280 for phones held upright, 1080p for
      large screens, 720p for everything else.
    - preload="none" plus a start in JS: nothing is downloaded for visitors
      with reduced motion, and the loop stops while the hero is off screen
      or the tab is hidden.
    - A pause button (WCAG 2.2.2), and the place name for each scene.
--}}
<div
    class="absolute inset-0"
    x-data="{
        playing: false,
        scene: 0,
        scenes: @js(array_column($scenes, 'at')),
        keys: @js(array_column($scenes, 'key')),
        reduced: window.matchMedia('(prefers-reduced-motion: reduce)').matches,
        userPaused: false,
        play() {
            const v = this.$refs.video;
            v.play().then(() => this.playing = true).catch(() => this.playing = false);
        },
        pause() { this.$refs.video.pause(); this.playing = false },
        toggle() {
            if (this.playing) { this.userPaused = true; this.pause() } else { this.userPaused = false; this.play() }
        },
        track() {
            const t = this.$refs.video.currentTime;
            let i = 0;
            this.scenes.forEach((at, n) => { if (t >= at) i = n });
            this.scene = i;
        },
        init() {
            if (this.reduced) return;
            new IntersectionObserver(([entry]) => {
                if (entry.isIntersecting && ! this.userPaused) this.play(); else if (! entry.isIntersecting) this.pause();
            }).observe(this.$el);
            document.addEventListener('visibilitychange', () => {
                if (document.hidden) this.pause(); else if (! this.userPaused) this.play();
            });
        },
    }"
>
    <div class="pointer-events-none absolute inset-0 overflow-hidden bg-petrol-deep" aria-hidden="true">
        <picture>
            <source media="(max-aspect-ratio: 4/5)" srcset="{{ asset($base.'-portrait-poster.webp') }}" width="720" height="1280">
            <img
                src="{{ asset($base.'-poster.webp') }}"
                width="1920"
                height="1080"
                alt=""
                fetchpriority="high"
                class="absolute inset-0 h-full w-full object-cover"
            >
        </picture>

        <video
            x-ref="video"
            class="absolute inset-0 h-full w-full object-cover opacity-0 transition-opacity duration-700"
            :class="playing && 'opacity-100'"
            muted
            loop
            playsinline
            preload="none"
            disablepictureinpicture
            @timeupdate="track()"
        >
            <source src="{{ asset($base.'-portrait.mp4') }}" type="video/mp4" media="(max-aspect-ratio: 4/5)">
            <source src="{{ asset($base.'-1080.mp4') }}" type="video/mp4" media="(min-width: 1280px)">
            <source src="{{ asset($base.'-720.mp4') }}" type="video/mp4">
        </video>
    </div>

    {{-- Place name and pause control. Above the readability overlay and
         the content, pinned to the bottom corners, clear of the scroll
         cue in the middle. --}}
    <div class="absolute inset-x-0 bottom-0 z-20">
        <div class="wrap flex items-end justify-between gap-4 pb-6">
            <p class="flex items-center gap-3 text-sm font-bold text-white/90" aria-live="off">
                <span class="h-px w-8 bg-amber" aria-hidden="true"></span>
                @foreach (array_unique(array_column($scenes, 'key')) as $i => $key)
                    <span x-show="keys[scene] === @js($key)" @if ($i > 0) x-cloak @endif>
                        {{ __('site.hero.film.places.'.$key) }}
                    </span>
                @endforeach
            </p>

            <button
                type="button"
                x-show="! reduced"
                @click="toggle()"
                class="pointer-events-auto flex h-11 w-11 items-center justify-center rounded-full border border-white/30 bg-petrol-deep/60 text-white transition-colors hover:bg-petrol-deep focus:outline-none focus-visible:ring-2 focus-visible:ring-white"
            >
                <span class="sr-only" x-text="playing ? @js(__('site.video.pause')) : @js(__('site.video.play'))">{{ __('site.video.pause') }}</span>
                <svg x-show="playing" class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M7 5h3v14H7zM14 5h3v14h-3z"/></svg>
                <svg x-show="! playing" x-cloak class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg>
            </button>
        </div>
    </div>
</div>
