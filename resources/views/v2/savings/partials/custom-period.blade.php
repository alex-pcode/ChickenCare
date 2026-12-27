<div class="sv2-dates">
    <x-v2.date name="from" :label="__('ui_v2.savings.from')"
        :value="$period->from?->format('Y-m-d')"
        max="{{ $period->to?->format('Y-m-d') ?? now()->format('Y-m-d') }}"
        hx-get="{{ route('app.savings.index') }}"
        hx-target="#savings-financial-summary"
        hx-swap="innerHTML"
        hx-trigger="change"
        hx-sync="this:queue last"
        hx-push-url="true"
        hx-include="[name='period'],[name='to']" />
    <x-v2.date name="to" :label="__('ui_v2.savings.to')"
        :value="$period->to?->format('Y-m-d')"
        min="{{ $period->from?->format('Y-m-d') }}"
        max="{{ now()->format('Y-m-d') }}"
        hx-get="{{ route('app.savings.index') }}"
        hx-target="#savings-financial-summary"
        hx-swap="innerHTML"
        hx-trigger="change"
        hx-sync="this:queue last"
        hx-push-url="true"
        hx-include="[name='period'],[name='from']" />
</div>
