<section class="lv2-reviews">
    <div class="lv2-wrap">
        <h2 class="lv2-title">Trusted by 25 chickens</h2>
        <p class="lv2-lead">100% approval. We asked them personally.</p>

        <div class="lv2-reviews__row">
            @foreach ([
                ['henrietta', 538, 560, 'Henrietta', 'Head of Laying Operations', 'BAWK! Finally, my human knows exactly how fabulous I am at laying eggs.'],
                ['hen-coin', 644, 640, 'Rooster Bob', 'Chief Ego Officer', 'This app makes my ladies look so productive, I take all the credit.'],
                ['clucky', 606, 560, 'Clucky', 'Professional Freeloader', 'My human used to worry about feed costs. Now they just spoil me more!'],
            ] as [$image, $width, $height, $name, $role, $quote])
                <figure class="lv2-review">
                    <blockquote>{{ $quote }}</blockquote>
                    <img src="{{ asset("images/v2/{$image}.webp") }}" alt="" width="{{ $width }}" height="{{ $height }}" loading="lazy">
                    <figcaption><strong>{{ $name }}</strong> {{ $role }}</figcaption>
                </figure>
            @endforeach
        </div>
    </div>
</section>
