@php
    $thisMonth = $stats['monthOverMonth']['thisMonthTotal'] ?? 0;
    $lastMonth = $stats['monthOverMonth']['previousMonthTotal'] ?? 0;

    $status = $stats['monthOverMonth']['status'] ?? 'no_expenses';
    $status = $status === 'new' ? 'early' : $status; // nothing last month to compare with
    $words = $status === 'early' ? 'steady' : $status;
    $heroStatus = match ($status) {
        'no_expenses' => 'neutral',
        'up' => 'warning',
        default => 'success',
    };
    $params = ['amount' => number_format($thisMonth, 2), 'day' => $stats['monthOverMonth']['comparedTo'] ?? ''];
@endphp

<div class="expenses-hero expenses-hero--{{ $heroStatus }}">
    <div class="expenses-hero__corner-badge" aria-hidden="true">
        <span class="expenses-hero__corner-badge-icon expenses-hero__corner-badge-icon--{{ $heroStatus }}">
            @if($heroStatus === 'success') ✅ @elseif($heroStatus === 'warning') ⚠️ @else 💸 @endif
        </span>
    </div>
    <div class="expenses-hero__media">
        <img src="/images/chicken-coin.webp"
             alt="{{ __('expenses.hero.image_alt') }}"
             class="expenses-hero__image expenses-hero__image--animated">
    </div>

    <div class="expenses-hero__side">
        <div class="expenses-hero__status expenses-hero__status--{{ $heroStatus }}" role="status">
            <div class="expenses-hero__status-text">
                <h2 class="expenses-hero__status-title">
                    <span class="d-none-mobile">{{ __('expenses.hero.status.'.$words.'_title') }}</span>
                    <span class="d-only-mobile">{{ __('expenses.hero.status.'.$words.'_short', $params) }}</span>
                </h2>
                <p class="expenses-hero__status-detail d-none-mobile">{{ __('expenses.hero.status.'.$status.'_detail', $params) }}</p>
            </div>
        </div>

        <x-ui.comparison-card
            :title="__('expenses.hero.comparison.title')"
            format="currency"
            semantic="inverse"
            :before="['value' => $lastMonth, 'label' => __('expenses.hero.comparison.last_month', ['day' => $params['day']])]"
            :after="['value' => $thisMonth, 'label' => __('expenses.hero.comparison.this_month')]"
        />
    </div>
</div>
