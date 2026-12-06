<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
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
}
