<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Carbon;

class FillEggMonthRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Render validation errors inside the fill form (not over the board) for htmx requests.
     */
    protected function failedValidation(Validator $validator): void
    {
        if ($this->hasHeader('HX-Request')) {
            $response = response()
                ->view('dashboard.v2.partials.logger-errors', ['messages' => $validator->errors()->all()], 422)
                ->header('HX-Retarget', '#ev2-fill-errors')
                ->header('HX-Reswap', 'innerHTML');

            throw new HttpResponseException($response);
        }

        parent::failedValidation($validator);
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'month' => ['required', 'date_format:Y-m', 'after_or_equal:2000-01', 'before_or_equal:today'],
            'count' => ['required', 'integer', 'min:0', 'max:1000'],
        ];
    }

    public function month(): Carbon
    {
        return Carbon::createFromFormat('!Y-m', $this->input('month'));
    }
}
