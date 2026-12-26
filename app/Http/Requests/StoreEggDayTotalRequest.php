<?php

namespace App\Http\Requests;

use App\Services\EggDayTotalService;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Carbon;

class StoreEggDayTotalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Render validation errors inside the logger (not over the board) for htmx requests.
     */
    protected function failedValidation(Validator $validator): void
    {
        if ($this->hasHeader('HX-Request')) {
            $response = response()
                ->view('dashboard.v2.partials.logger-errors', ['messages' => $validator->errors()->all()], 422)
                ->header('HX-Retarget', '#dv2-logger-errors')
                ->header('HX-Reswap', 'innerHTML');

            throw new HttpResponseException($response);
        }

        parent::failedValidation($validator);
    }

    /**
     * Normalize an all-digits count (e.g. "05") to a real integer so the
     * integer rule doesn't reject otherwise-valid leading-zero input.
     */
    protected function prepareForValidation(): void
    {
        $count = $this->input('count');

        if (is_string($count) && preg_match('/^\d+$/', trim($count))) {
            $this->merge(['count' => (int) $count]);
        }
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'count' => ['required', 'integer', 'min:0', 'max:1000'],
            ...SaveEggGroupRequest::detailRules(),
        ];
    }

    /**
     * Eggs logged with a size or colour are left alone here, so the day's
     * total can never go below them.
     *
     * @return list<callable>
     */
    public function after(EggDayTotalService $eggDayTotalService): array
    {
        return [
            function (Validator $validator) use ($eggDayTotalService): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $detailed = $eggDayTotalService->detailedCount($this->user(), $this->day());

                if ($this->total() < $detailed) {
                    $validator->errors()->add('count', trans_choice(
                        $this->routeIs('app.eggs.v2.*') ? 'eggs_v2.day.below_detailed' : 'dashboard_v2.logger.below_detailed',
                        $detailed,
                    ));
                }
            },
        ];
    }

    public function day(): Carbon
    {
        return Carbon::createFromFormat('Y-m-d', $this->input('date'))->startOfDay();
    }

    public function total(): int
    {
        return (int) $this->input('count');
    }

    /**
     * @return array{size: ?string, color: ?string, notes: ?string}
     */
    public function details(): array
    {
        return [
            'size' => $this->validated('size'),
            'color' => $this->validated('color'),
            'notes' => $this->validated('notes'),
        ];
    }
}
