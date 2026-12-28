<section class="lv2-reviews">
    <div class="lv2-wrap">
        <h2 class="lv2-title">{{ __('landing.reviews.title') }}</h2>
        <p class="lv2-lead">{{ __('landing.reviews.lead') }}</p>

        <div class="lv2-reviews__row">
            @foreach ([
                ['henrietta', 538, 560, 'henrietta'],
                ['business', 576, 760, 'rooster'],
                ['clucky', 606, 560, 'clucky'],
            ] as [$image, $width, $height, $who])
                <figure class="lv2-review">
                    <blockquote>{{ __("landing.reviews.{$who}.quote") }}</blockquote>
                    <img src="{{ asset("images/v2/{$image}.webp") }}" alt="" width="{{ $width }}" height="{{ $height }}" loading="lazy">
                    <figcaption><strong>{{ __("landing.reviews.{$who}.name") }}</strong> {{ __("landing.reviews.{$who}.role") }}</figcaption>
                </figure>
            @endforeach
        </div>
    </div>
</section>
