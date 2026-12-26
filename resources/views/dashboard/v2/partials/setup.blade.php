<section class="dv2-panel" aria-labelledby="dv2-setup-title">
    <header class="dv2-panel__head">
        <h2 class="dv2-title" id="dv2-setup-title">{{ __('dashboard_v2.setup.heading') }}</h2>
        <p class="dv2-muted">{{ __('dashboard_v2.setup.progress', ['done' => $setup['done'], 'total' => $setup['total']]) }}</p>
    </header>
    <ol class="dv2-steps">
        @foreach ($setup['items'] as $item)
            <li @class(['dv2-step', 'dv2-step--done' => $item['completed']])>
                <span class="dv2-step__mark" aria-hidden="true">{{ $item['completed'] ? '✓' : $loop->iteration }}</span>
                <span class="dv2-step__label">{{ $item['label'] }}</span>
                @if ($item['completed'])
                    <span class="dv2-muted">{{ __('dashboard_v2.setup.done') }}</span>
                @else
                    <a class="dv2-link" href="{{ $item['key'] === 'add-eggs' ? '#dv2-logger' : $item['action_href'] }}">{{ $item['action'] }}</a>
                @endif
            </li>
        @endforeach
    </ol>
</section>
