<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class DomainContentUpdateRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'updated_by' => ['required', 'integer'],
            'items' => ['bail', 'required', 'array', 'min:1'],
            'items.*.domain_id' => ['bail', 'required', 'integer', 'exists:domains,id'],
            'items.*.content' => ['bail', 'required', 'string'],
        ];
    }
}
