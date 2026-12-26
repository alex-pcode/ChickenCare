<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreEggDayTotalRequest;
use App\Models\User;
use App\Services\DashboardV2Service;
use App\Services\EggDayTotalService;
use App\Services\SetupProgressService;
use App\Traits\HandlesHtmx;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class DashboardV2Controller extends Controller
{
    use HandlesHtmx;

    public function __construct(
        private readonly DashboardV2Service $dashboardService,
        private readonly SetupProgressService $setupProgressService,
    ) {}

    public function index(Request $request): View
    {
        return view('dashboard.v2.index', [
            ...$this->boardData($request->user()),
            'playWelcomeAnimation' => (bool) $request->session()->pull('play_welcome_animation', false),
        ]);
    }

    public function storeEggs(StoreEggDayTotalRequest $request, EggDayTotalService $eggDayTotalService): Response|RedirectResponse
    {
        $user = $request->user();

        $eggDayTotalService->set($user, $request->day(), $request->total());

        if ($this->isHtmx($request)) {
            return response()
                ->view('dashboard.v2.board', [...$this->boardData($user), 'savedDate' => $request->day()->toDateString(), 'justSaved' => true])
                ->header('HX-Trigger', json_encode(['toast:success' => __('dashboard_v2.logger.saved_toast')]));
        }

        return redirect()->route('app.dashboard.v2')
            ->with('success', __('dashboard_v2.logger.saved_toast'));
    }

    /**
     * @return array<string, mixed>
     */
    private function boardData(User $user): array
    {
        return [
            ...$this->dashboardService->getBoard($user),
            'firstName' => str($user->name ?? '')->trim()->before(' ')->toString(),
            'setup' => $this->setupSteps($user),
        ];
    }

    /**
     * Setup steps still worth showing. Every step except logging eggs opens a
     * premium page, so free users get none rather than links that bounce back.
     *
     * @return array{items: list<array<string, mixed>>, done: int, total: int}|null
     */
    private function setupSteps(User $user): ?array
    {
        if (! $user->isPremium()) {
            return null;
        }

        $progress = $this->setupProgressService->compute($user);

        if ($progress['percentage'] >= 100) {
            return null;
        }

        return [
            'items' => $progress['items'],
            'done' => collect($progress['items'])->where('completed', true)->count(),
            'total' => count($progress['items']),
        ];
    }
}
