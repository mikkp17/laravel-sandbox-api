<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class StoreTimeseriesRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, \Closure|string>|string>
     */
    public function rules(): array
    {
        return [
            'metric' => ['required', 'string', 'in:footfall'],
            'date' => [
                'required',
                'string',
                'date_format:Y-m-d',
                static function (string $attribute, mixed $value, \Closure $fail): void {
                    if (! is_string($value) || ! preg_match('/^(\\d{4})-(\\d{2})-(\\d{2})$/', $value, $parts)) {
                        return;
                    }

                    if (! checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])) {
                        $fail('The '.$attribute.' must match format YYYY-MM-DD.');
                    }
                },
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'metric.in' => 'The selected metric is invalid. Allowed: footfall.',
            'date.date_format' => 'The date must match format YYYY-MM-DD.',
        ];
    }

    /**
     * @return array{metric: string, date: string}
     */
    public static function validateQuery(Request $request): array
    {
        $formRequest = new self;

        $validator = Validator::make($request->query(), $formRequest->rules(), $formRequest->messages());

        $validator->after(function (\Illuminate\Validation\Validator $validator) use ($request): void {
            $unexpectedKeys = array_values(array_diff(array_keys($request->query()), ['metric', 'date']));

            foreach ($unexpectedKeys as $unexpectedKey) {
                $validator->errors()->add($unexpectedKey, 'The '.$unexpectedKey.' parameter is not allowed.');
            }
        });

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        /** @var array{metric: string, date: string} $validated */
        $validated = $validator->validated();

        return $validated;
    }
}
