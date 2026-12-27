<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSaleRequest;
use App\Http\Requests\UpdateSaleRequest;
use App\Models\Sale;
use App\Services\CrmReportsService;
use App\Support\RecordPeriod;
use App\Traits\HandlesHtmx;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class SaleController extends Controller
{
    use HandlesHtmx;

    public function index(Request $request): mixed
    {
        $period = RecordPeriod::tryFrom($request->query('period'));

        $sales = $request->user()->sales()
            ->with('customer')
            ->when($period, fn ($query) => $period->constrain($query, 'sale_date'))
            ->orderBy('sale_date', 'desc')
            ->orderBy('id', 'desc')
            ->paginate(15)
            ->withQueryString();

        if ($this->isHtmx($request) && ! $this->isHistoryRestore($request) && $request->hasAny(['page', 'period'])) {
            return view('sales.partials.table', compact('sales', 'period'));
        }

        $customers = $request->user()->customers()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('sales.index', [
            'sales' => $sales,
            'customers' => $customers,
            'period' => $period,
            'periodMonths' => RecordPeriod::months($request->user()->sales(), 'sale_date', $period),
        ]);
    }

    public function store(StoreSaleRequest $request): mixed
    {
        $sale = $request->user()->sales()->create($request->validated());
        $sale->load('customer');

        app(CrmReportsService::class)->clearCacheForUser($request->user());

        if ($this->isHtmx($request)) {
            return response()
                ->view('sales.partials.entry-row', compact('sale'))
                ->header('HX-Trigger', 'crm:changed');
        }

        return redirect()->route('app.sales.index')->with('success', __('crm.messages.sale_recorded'));
    }

    public function show(Request $request, Sale $sale): mixed
    {
        Gate::authorize('view', $sale);

        $sale->load('customer');

        return view('sales.partials.entry-row', compact('sale'));
    }

    public function editForm(Request $request, Sale $sale): mixed
    {
        Gate::authorize('update', $sale);

        $customers = $request->user()->customers()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('sales.partials.edit-form', compact('sale', 'customers'));
    }

    public function update(UpdateSaleRequest $request, Sale $sale): mixed
    {
        Gate::authorize('update', $sale);

        $sale->update($request->validated());
        $sale->load('customer');

        app(CrmReportsService::class)->clearCacheForUser($request->user());

        if ($this->isHtmx($request)) {
            return response()
                ->view('sales.partials.entry-row', compact('sale'))
                ->header('HX-Trigger', 'crm:changed');
        }

        return redirect()->route('app.sales.index')->with('success', __('crm.messages.sale_updated'));
    }

    public function destroy(Request $request, Sale $sale): mixed
    {
        Gate::authorize('delete', $sale);

        $sale->delete();

        app(CrmReportsService::class)->clearCacheForUser($request->user());

        if ($this->isHtmx($request)) {
            return response('', 200)->header('HX-Trigger', 'crm:changed');
        }

        return redirect()->route('app.sales.index')->with('success', __('crm.messages.sale_deleted'));
    }

    /**
     * Switches paid and unpaid, or sets the given `paid`, so a repeated tap can't undo it.
     */
    public function togglePayment(Request $request, Sale $sale): mixed
    {
        Gate::authorize('update', $sale);

        $sale->update(['paid' => $request->has('paid') ? $request->boolean('paid') : ! $sale->paid]);
        $sale->load('customer');

        app(CrmReportsService::class)->clearCacheForUser($request->user());

        return response()
            ->view('sales.partials.entry-row', compact('sale'))
            ->header('HX-Trigger', 'crm:changed');
    }
}
