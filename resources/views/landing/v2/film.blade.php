@php($film = 'videos/film-'.(app()->isLocale('sr') ? 'sr' : 'en'))

<section class="lv2-film">
    <div class="lv2-wrap">
        <h2 class="lv2-title">{{ __('landing.film.title') }}</h2>

        {{-- Nothing but the poster is downloaded until it's played --}}
        <div class="lv2-film__frame" x-data="{ playing: false }">
            <video
                x-ref="film"
                preload="none"
                playsinline
                aria-label="{{ __('landing.film.label') }}"
                :controls="playing"
                @ended="playing = false"
            >
                <source media="(max-width: 767px)" src="{{ asset($film.'-square.mp4') }}" type="video/mp4">
                <source src="{{ asset($film.'.mp4') }}" type="video/mp4">
            </video>

            <button type="button" class="lv2-film__play" x-show="!playing" @click="playing = true; $refs.film.play(); $refs.film.focus()" aria-label="{{ __('landing.film.play') }}">
                <picture>
                    <source media="(max-width: 767px)" srcset="{{ asset($film.'-square.webp') }}" width="900" height="900">
                    <img src="{{ asset($film.'.webp') }}" alt="" width="1600" height="900" loading="lazy">
                </picture>
                <svg viewBox="0 0 24 24" fill="currentColor" stroke="currentColor" stroke-width="2.5" stroke-linejoin="round" aria-hidden="true"><path d="M8.5 5.5v13l10-6.5z"/></svg>
            </button>
        </div>
    </div>
</section>
