<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

class StoreEndpointRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:100',
            ],

            'url' => [
                'required',
                'url:http,https',
                'max:2048',
                Rule::in(config('endpointwatch.allowed_urls')),
            ],

            'expected_status' => [
                'required',
                'integer',
                'between:100,599',
            ],

            'timeout_seconds' => [
                'required',
                'integer',
                'between:1,30',
            ],

            'latency_threshold_ms' => [
                'required',
                'integer',
                'between:100,30000',
            ],

            'expect_json' => [
                'sometimes',
                'boolean',
            ],

            'is_active' => [
                'sometimes',
                'boolean',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'url.in' => 'This URL is not allowed for monitoring.',
        ];
    }

    protected function failedValidation(
        Validator $validator
    ): void {
        Log::warning('endpoint.validation_failed', [
            'actor' => 'user:'.$this->user()->id,

            'action' => $this->isMethod('POST')
                ? 'endpoint.create'
                : 'endpoint.update',

            'cause' => 'validation_failed',

            'invalid_fields' => array_keys(
                $validator->errors()->toArray()
            ),
        ]);

        parent::failedValidation($validator);
    }
}
