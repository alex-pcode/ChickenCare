<?php

namespace App\Http\Controllers;

use App\Http\Requests\SavingsPreferencesRequest;
use App\Services\ProfitReportService;
use App\Services\SavingsAnalysisService;
use App\Support\SavingsPeriod;
use App\Traits\HandlesHtmx;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SavingsPreferencesController extends Controller
{
    use HandlesHtmx;

    public function update(SavingsPreferencesRequest $request, SavingsAnalysisService $service, ProfitReportService $profit): RedirectResponse|View
    {
        $user = $request->user();
        $user->update($request->validated());

        if ($this->isHtmx($request)) {
            $period = SavingsPeriod::fromRequest('month');
            $summary = $service->financialSummary($user, $period);
            $analysis = $service->costAnalysis($user, $period, $summary['eggPrice']);
            $report = $profit->for($user, $period);

            return view('savings.partials.financial-summary', compact('summary', 'period', 'analysis', 'report'));
        }

        return redirect()->back()->with('success', __('savings.messages.preferences_updated'));
    }
}
