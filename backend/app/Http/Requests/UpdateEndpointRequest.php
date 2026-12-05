<?php

namespace App\Http\Requests;

class UpdateEndpointRequest extends StoreEndpointRequest
{
    public function rules(): array
    {
        return array_map(
            fn (array $rules) => in_array('required', $rules, true)
                ? ['sometimes', ...$rules]
                : $rules,
            parent::rules()
        );
    }
}
