<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Carbon;

class SaveEggGroupRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Render validation errors beside the day's eggs (not over the board) for htmx requests.
     */
    protected function failedValidation(Validator $validator): void
    {
        if ($this->hasHeader('HX-Request')) {
            $response = response()
                ->view('dashboard.v2.partials.logger-errors', ['messages' => $validator->errors()->all()], 422)
                ->header('HX-Retarget', '#ev2-group-errors')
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
            'date' => $this->isMethod('POST') ? ['required', 'date_format:Y-m-d', 'before_or_equal:today'] : ['exclude'],
            'count' => ['required', 'integer', 'min:0', 'max:1000'],
            ...self::detailRules(),
            'already_counted' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, list<string>>
     */
    public static function detailRules(): array
    {
        return [
            'size' => ['nullable', 'in:small,medium,large,extra-large,jumbo'],
            'color' => ['nullable', 'in:white,brown,blue,green,speckled,cream'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return list<callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($this->isMethod('POST') && ! $this->filled('size') && ! $this->filled('color') && ! $this->filled('notes')) {
                    $validator->errors()->add('size', __('eggs_v2.groups.nothing_chosen'));
                }
            },
        ];
    }

    public function day(): Carbon
    {
        return Carbon::createFromFormat('Y-m-d', $this->input('date'))->startOfDay();
    }

    /**
     * @return array{count: int, size: ?string, color: ?string, notes: ?string}
     */
    public function group(): array
    {
        return [
            'count' => $this->integer('count'),
            'size' => $this->validated('size'),
            'color' => $this->validated('color'),
            'notes' => $this->validated('notes'),
        ];
    }
}
