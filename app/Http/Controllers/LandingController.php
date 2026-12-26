<?php

namespace App\Http\Controllers;

use App\Services\ViabilityService;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;
use Illuminate\View\View;

class LandingController extends Controller
{
    public function index(): View
    {
        return view('welcome');
    }

    /**
     * Preview of the redesigned homepage. Kept out of search engines while v1 is live.
     */
    public function v2(ViabilityService $viabilityService): Response
    {
        return response()
            ->view('landing.v2', [
                'estimateDefaults' => $viabilityService->getNewDefaults(),
                'estimateOptions' => Arr::only(__('viability.js'), ['acquisitionOptions', 'feedOptions', 'productionOptions']),
            ])
            ->header('X-Robots-Tag', 'noindex');
    }

    public function costs(ViabilityService $viabilityService): View
    {
        return view('landing.costs', [
            'newDefaults' => $viabilityService->getNewDefaults(),
        ]);
    }

    public function privacy(): View
    {
        return view('landing.privacy');
    }
}
