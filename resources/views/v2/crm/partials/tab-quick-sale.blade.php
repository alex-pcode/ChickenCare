<div class="crmv2-quick" x-data="quickSale()">
    <template x-if="error">
        <x-v2.banner type="error"><span x-text="error"></span></x-v2.banner>
    </template>

    <x-v2.card :title="__('crm.quick_sale.form.title')" :subtitle="__('crm.quick_sale.form.subtitle')">
        <x-slot:actions>
            <x-v2.link :href="route('app.sales.index')">{{ __('ui_v2.crm.all_sales') }}</x-v2.link>
        </x-slot:actions>
        <form class="v2-form crmv2-saleform" hx-boost="false" x-on:submit.prevent="submitSale">
            @csrf
            <div class="crmv2-half">
                <x-v2.select id="qs-customer" :label="__('crm.quick_sale.form.fields.customer')" required x-model="customer_id"
                    :disabled="$customers->isEmpty()"
                    :placeholder="$customers->isEmpty() ? __('crm.quick_sale.form.placeholders.customer_empty') : __('crm.quick_sale.form.placeholders.customer')"
                    :options="$customers->pluck('name', 'id')->all()" />
            </div>
            <div class="crmv2-half">
                <x-v2.date id="qs-date" :label="__('crm.quick_sale.form.fields.sale_date')" required x-model="sale_date" :max="today()->format('Y-m-d')" />
            </div>
            <x-v2.input id="qs-eggs" type="number" min="0" :label="__('crm.quick_sale.form.fields.number_of_eggs')" required
                :placeholder="__('crm.quick_sale.form.placeholders.eggs_count')"
                x-model.number="eggs_count" x-on:input="recalcTotal()" x-on:click="$el.select()" x-on:focus="$el.select()" />
            <x-v2.input id="qs-price-per-egg" type="number" step="0.01" min="0" :label="__('crm.quick_sale.form.fields.price_per_egg')"
                :placeholder="__('crm.quick_sale.form.placeholders.price_per_egg')"
                x-model.number="price_per_egg" x-on:input="recalcTotal()" x-on:click="$el.select()" x-on:focus="$el.select()" />

            <template x-if="eggs_count >= 12">
                <p class="v2-muted crmv2-dozen">
                    <span x-text="Math.floor(eggs_count / 12)"></span> {{ __('crm.quick_sale.form.labels.dozen') }} + <span x-text="eggs_count % 12"></span> {{ __('crm.quick_sale.form.labels.individual') }}
                </p>
            </template>

            <div class="crmv2-notes">
                <x-v2.textarea id="qs-notes" :rows="2" :label="__('crm.quick_sale.form.fields.notes')"
                    :placeholder="__('crm.quick_sale.form.placeholders.notes')" x-model="notes" />
            </div>

            <label class="crmv2-check">
                <input type="checkbox" id="qs-paid" x-model="paid">
                {{ __('ui_v2.crm.paid') }}
            </label>

            <button type="submit" class="v2-btn v2-btn--yolk crmv2-submit"
                x-bind:class="{ 'crmv2-submit--done': success }"
                x-bind:disabled="submitting || success || !customer_id || eggs_count === 0"
                x-text="buttonLabel"></button>
        </form>
    </x-v2.card>

    {{-- Outside the form, so a refresh after a payment leaves a half-typed sale alone --}}
    <div id="crm-owed" class="crmv2-owed" data-refresh>
        @include('crm.partials.owed-sales')
    </div>
</div>

<script>
function quickSale() {
    return {
        customer_id: '',
        sale_date: '{{ today()->format("Y-m-d") }}',
        eggs_count: 0,
        price_per_egg: 0.30,
        total_amount: 0,
        notes: '',
        paid: true,
        submitting: false,
        success: false,
        error: null,
        manualTotal: false,

        get buttonLabel() {
            const amountLabel = `$${this.total_amount.toFixed(2)}`;

            if (this.submitting) return @js(__('crm.quick_sale.actions.recording'));
            if (this.success) return @js(__('crm.quick_sale.actions.recorded'));
            if (this.total_amount === 0 && this.eggs_count > 0) return @js(__('crm.quick_sale.actions.record_free'));

            return @js(__('crm.quick_sale.actions.record_with_amount', ['amount' => '__amount__']))
                .replace('__amount__', amountLabel);
        },

        recalcTotal() {
            if (!this.manualTotal) {
                this.total_amount = parseFloat((this.eggs_count * this.price_per_egg).toFixed(2));
            }
        },

        async submitSale() {
            this.error = null;
            this.submitting = true;

            const dozen_count = Math.floor(this.eggs_count / 12);
            const individual_count = this.eggs_count % 12;

            try {
                const response = await fetch('{{ route("app.sales.store") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'HX-Request': 'true',
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({
                        customer_id: this.customer_id,
                        sale_date: this.sale_date,
                        dozen_count,
                        individual_count,
                        total_amount: this.total_amount,
                        notes: this.notes,
                        paid: this.paid,
                    }),
                });

                if (!response.ok) {
                    // The app answers these with a list of messages in HTML
                    const page = new DOMParser().parseFromString(await response.text(), 'text/html');
                    this.error = page.querySelector('.form-error')?.textContent || @js(__('crm.quick_sale.errors.record_failed'));
                    return;
                }

                this.success = true;
                const savedPrice = this.price_per_egg;
                setTimeout(() => {
                    this.success = false;
                    this.customer_id = '';
                    this.eggs_count = 0;
                    this.total_amount = 0;
                    this.notes = '';
                    this.paid = true;
                    this.manualTotal = false;
                    this.price_per_egg = savedPrice;
                }, 2500);

                document.body.dispatchEvent(new CustomEvent('crm:changed'));
                document.dispatchEvent(new CustomEvent('v2:refresh'));
            } catch (err) {
                this.error = @js(__('crm.quick_sale.errors.network'));
            } finally {
                this.submitting = false;
            }
        }
    };
}
</script>
