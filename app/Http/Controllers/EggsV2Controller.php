<?php

namespace App\Http\Controllers;

use App\Http\Requests\FillEggMonthRequest;
use App\Http\Requests\SaveEggGroupRequest;
use App\Http\Requests\StoreEggDayTotalRequest;
use App\Models\EggEntry;
use App\Services\EggDayTotalService;
use App\Services\EggsV2Service;
use App\Traits\HandlesHtmx;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class EggsV2Controller extends Controller
{
    use HandlesHtmx;

    public function __construct(
        private readonly EggsV2Service $eggsService,
        private readonly EggDayTotalService $eggDayTotalService,
    ) {}

    public function index(Request $request): View
    {
        $day = $this->date($request->query('day'), 'Y-m-d');
        $isPartial = $request->header('HX-Target') === 'eggs-v2' && ! $request->hasHeader('HX-History-Restore-Request');

        return view($isPartial ? 'eggs.v2.board' : 'eggs.v2.index', [
            ...$this->eggsService->getPage($request->user(), $this->calendarView($request->query('view')), $day),
            'revealDay' => $isPartial && $day !== null,
        ]);
    }

    public function storeDay(StoreEggDayTotalRequest $request): Response|RedirectResponse
    {
        $this->eggDayTotalService->setWithDetails($request->user(), $request->day(), $request->total(), $request->details());

        return $this->saved($request, $request->day(), __('eggs_v2.toast.saved'));
    }

    public function storeGroup(SaveEggGroupRequest $request): Response|RedirectResponse
    {
        $this->eggDayTotalService->addGroup($request->user(), $request->day(), $request->group(), $request->boolean('already_counted'));

        return $this->saved($request, $request->day(), __('eggs_v2.toast.saved'));
    }

    public function updateGroup(SaveEggGroupRequest $request, EggEntry $egg): Response|RedirectResponse
    {
        Gate::authorize('update', $egg);

        $egg->update($request->group());

        return $this->saved($request, $egg->date, __('eggs_v2.toast.saved'));
    }

    public function destroyGroup(Request $request, EggEntry $egg): Response|RedirectResponse
    {
        Gate::authorize('delete', $egg);

        $egg->delete();

        return $this->saved($request, $egg->date, __('eggs_v2.toast.deleted'));
    }

    public function fill(FillEggMonthRequest $request): Response|RedirectResponse
    {
        $filled = $this->eggDayTotalService->fillEmptyDays($request->user(), $request->month(), $request->integer('count'));

        return $this->saved($request, $this->date($request->input('day'), 'Y-m-d'), trans_choice('eggs_v2.toast.filled', $filled));
    }

    private function saved(Request $request, ?Carbon $day, string $message): Response|RedirectResponse
    {
        $view = $this->calendarView($request->input('view'));

        if ($this->isHtmx($request)) {
            return response()
                ->view('eggs.v2.board', [
                    ...$this->eggsService->getPage($request->user(), $view, $day),
                    'justSaved' => true,
                ])
                ->header('HX-Trigger', json_encode(['toast:success' => $message]));
        }

        return redirect()
            ->route('app.eggs.v2', array_filter(['view' => $view instanceof Carbon ? $view->format('Y-m') : $view, 'day' => $day?->toDateString()]))
            ->with('success', $message);
    }

    /**
     * What the calendar shows: a number of days up to today, or a month.
     */
    private function calendarView(mixed $value): int|Carbon|null
    {
        return is_string($value) && in_array((int) $value, EggsV2Service::RANGES, true) && ctype_digit($value)
            ? (int) $value
            : $this->date($value, 'Y-m');
    }

    /**
     * Reads a date from the page address. Anything that isn't one falls back to today.
     */
    private function date(mixed $value, string $format): ?Carbon
    {
        if (! is_string($value) || ! Carbon::hasFormat($value, $format)) {
            return null;
        }

        $date = Carbon::createFromFormat('!'.$format, $value);

        return $date->format($format) === $value && $date->year >= EggsV2Service::FIRST_YEAR ? $date : null;
    }
}
