<?php

namespace App\Http\Controllers;

use App\Http\Middleware\UseUiVersion;
use App\Services\ViabilityService;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;
use Illuminate\View\View;

class LandingController extends Controller
{
    public function index(ViabilityService $viabilityService): View
    {
        if (UseUiVersion::isV2()) {
            return view('landing.v2', $this->v2Data($viabilityService));
        }

        return view('welcome');
    }

    /**
     * The redesigned homepage at a fixed address, whichever version is on. Kept out
     * of search engines, as it is the same page as the homepage itself.
     */
    public function v2(ViabilityService $viabilityService): Response
    {
        return response()
            ->view('landing.v2', $this->v2Data($viabilityService))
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

    /**
     * @return array{estimateDefaults: array<string, mixed>, estimateOptions: array<string, mixed>}
     */
    private function v2Data(ViabilityService $viabilityService): array
    {
        return [
            'estimateDefaults' => $viabilityService->getNewDefaults(),
            'estimateOptions' => Arr::only(__('viability.js'), ['acquisitionOptions', 'feedOptions', 'productionOptions']),
        ];
    }
}
