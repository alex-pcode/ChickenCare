<x-v2.select name="customer_id" id="crm-customer-select"
    :label="__('crm.reports.select_customer')"
    :placeholder="__('crm.reports.choose_customer')"
    :options="$customers->pluck('name', 'id')->all()"
    :value="$customerId"
    hx-get="{{ route('app.crm.reports', ['view' => 'customer']) }}" hx-trigger="change" hx-sync="this:queue last"
    hx-target="#crm-reports-content" hx-swap="innerHTML" />
