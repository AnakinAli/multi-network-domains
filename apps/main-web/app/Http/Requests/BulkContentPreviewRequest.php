<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class BulkContentPreviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'select_all' => ['sometimes', 'boolean'],
            'search' => ['nullable', 'string', 'max:255'],
            'domain_ids' => ['nullable', 'array', 'max:5000'],
            'domain_ids.*' => ['required', 'string', 'regex:/^api_[12]:\d+$/'],
            'exclude_domain_ids' => ['nullable', 'array', 'max:5000'],
            'exclude_domain_ids.*' => ['required', 'string', 'regex:/^api_[12]:\d+$/'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $selectAll = $this->boolean('select_all');
            $domainIds = $this->input('domain_ids');

            if (! is_array($domainIds)) {
                $domainIds = [];
            }

            if ($selectAll) {
                if ($domainIds !== []) {
                    $validator->errors()->add('domain_ids', __('Cannot send domain_ids when select_all is true.'));
                }
            } elseif (count($domainIds) < 1) {
                $validator->errors()->add('domain_ids', __('validation.required', ['attribute' => 'domain ids']));
            }

            $exclude = $this->input('exclude_domain_ids');

            if (! $selectAll && is_array($exclude) && count($exclude) > 0) {
                $validator->errors()->add(
                    'exclude_domain_ids',
                    __('exclude_domain_ids may only be sent when select_all is true.'),
                );
            }
        });
    }
}
