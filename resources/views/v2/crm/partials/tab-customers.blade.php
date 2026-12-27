<div class="crmv2-customers" x-data="customerForm()">
    <template x-if="error">
        <x-v2.banner type="error" class="crmv2-error">
            <span x-text="error"></span>
            <button type="button" class="v2-link" x-on:click="error = null">{{ __('crm.customers.dismiss_error') }}</button>
        </x-v2.banner>
    </template>

    <x-v2.card :title="__('crm.customers.title')">
        <x-slot:actions>
            <x-v2.button size="small" x-bind:disabled="formOpen" x-on:click="openAddForm()">{{ __('crm.customers.add') }}</x-v2.button>
        </x-slot:actions>

        {{-- Inline add / edit form --}}
        <div x-show="formOpen" x-cloak>
            <div class="crmv2-form">
                <h3 class="v2-title" x-text="editing ? @js(__('crm.customers.form.title_edit')) : @js(__('crm.customers.form.title_add'))"></h3>
                <p class="v2-muted">{{ __('crm.customers.form.subtitle') }}</p>
                <form class="v2-form" hx-boost="false" x-on:submit.prevent="submitCustomer">
                    @csrf
                    <x-v2.form-row :cols="2">
                        <x-v2.input id="cf-name" :label="__('crm.customers.form.name')" :placeholder="__('crm.customers.form.name_placeholder')" required x-model="form.name" />
                        <x-v2.input id="cf-phone" :label="__('crm.customers.form.phone')" :placeholder="__('crm.customers.form.phone_placeholder')" x-model="form.phone" />
                    </x-v2.form-row>
                    <x-v2.textarea id="cf-notes" :rows="3" :label="__('crm.customers.form.notes')" :placeholder="__('crm.customers.form.notes_placeholder')" x-model="form.notes" />
                    <div class="crmv2-form__actions">
                        <button type="submit" class="v2-btn v2-btn--violet v2-btn--small"
                            x-bind:disabled="submitting || !form.name.trim()"
                            x-bind:aria-busy="submitting"
                            x-text="editing ? @js(__('crm.customers.form.save_edit')) : @js(__('crm.customers.form.save_add'))"></button>
                        <x-v2.button variant="quiet" size="small" x-on:click="closeForm()">{{ __('crm.customers.form.cancel') }}</x-v2.button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Kept in step after a save or delete; the sort link's answer lands here too --}}
        <div id="crm-customers-table" data-refresh>
            @include('crm.partials.customers-table')
        </div>
    </x-v2.card>
</div>

<script>
function customerForm() {
    return {
        formOpen: false,
        editing: null,
        submitting: false,
        error: null,
        deleteArmed: null,
        deleteTimer: null,
        form: { name: '', phone: '', notes: '' },

        openAddForm() {
            this.editing = null;
            this.form = { name: '', phone: '', notes: '' };
            this.formOpen = true;
        },

        openEditForm(customer) {
            this.editing = customer.id;
            this.form = {
                name: customer.name,
                phone: customer.phone || '',
                notes: customer.notes || '',
            };
            this.formOpen = true;
            window.scrollTo({ top: 0, behavior: 'smooth' });
        },

        closeForm() {
            this.formOpen = false;
            this.editing = null;
            this.form = { name: '', phone: '', notes: '' };
            this.error = null;
        },

        async submitCustomer() {
            this.submitting = true;
            this.error = null;

            const url = this.editing
                ? `/app/customers/${this.editing}`
                : '{{ route("app.customers.store") }}';
            const method = this.editing ? 'PUT' : 'POST';

            try {
                const response = await fetch(url, {
                    method,
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'HX-Request': 'true',
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify(this.form),
                });

                if (!response.ok) {
                    // The app answers these with a list of messages in HTML
                    const page = new DOMParser().parseFromString(await response.text(), 'text/html');
                    this.error = page.querySelector('.form-error')?.textContent || @js(__('crm.customers.errors.save_failed'));
                    return;
                }

                this.closeForm();
                // Refresh customers tab
                htmx.ajax('GET', '{{ route("app.crm.index", ["tab" => "customers"]) }}', {
                    source: '#crm-tab-content',
                    target: '#crm-tab-content',
                    swap: 'innerHTML',
                });
            } catch (err) {
                this.error = @js(__('crm.customers.errors.network'));
            } finally {
                this.submitting = false;
            }
        },

        armDelete(customerId) {
            if (this.deleteArmed === customerId) {
                this.confirmDelete(customerId);
                return;
            }

            this.deleteArmed = customerId;
            clearTimeout(this.deleteTimer);
            this.deleteTimer = setTimeout(() => {
                this.deleteArmed = null;
            }, 3000);
        },

        async confirmDelete(customerId) {
            clearTimeout(this.deleteTimer);
            this.deleteArmed = null;
            try {
                const response = await fetch(`/app/customers/${customerId}`, {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'HX-Request': 'true',
                    },
                });

                if (!response.ok) {
                    this.error = @js(__('crm.customers.errors.delete_failed'));
                    return;
                }

                const row = document.getElementById(`crm-customer-${customerId}`);
                if (row) {
                    row.style.opacity = '0';
                    row.style.transition = 'opacity 0.3s ease';
                    setTimeout(() => row.remove(), 300);
                }
                document.body.dispatchEvent(new CustomEvent('crm:changed'));
                document.dispatchEvent(new CustomEvent('v2:refresh'));
            } catch (err) {
                this.error = @js(__('crm.customers.errors.delete_failed'));
            }
        },
    };
}
</script>
