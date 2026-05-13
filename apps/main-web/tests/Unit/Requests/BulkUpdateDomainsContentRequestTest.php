<?php

use App\Http\Requests\BulkUpdateDomainsContentRequest;
use Illuminate\Support\Facades\Validator;

function bulkUpdateDomainsContentValidator(array $payload): \Illuminate\Validation\Validator
{
    $request = new BulkUpdateDomainsContentRequest;
    $request->merge($payload);

    $validator = Validator::make($payload, $request->rules());
    $request->withValidator($validator);

    return $validator;
}

test('bulk update domains content request authorizes all authenticated controller calls', function (): void {
    expect((new BulkUpdateDomainsContentRequest)->authorize())->toBeTrue();
});

test('bulk update domains content request accepts explicit domain ids', function (): void {
    $validator = bulkUpdateDomainsContentValidator([
        'content' => 'Fresh content',
        'domain_ids' => ['api_1:10', 'api_2:20'],
    ]);

    expect($validator->passes())->toBeTrue();
});

test('bulk update domains content request accepts select all with optional exclusions and search', function (): void {
    $validator = bulkUpdateDomainsContentValidator([
        'content' => 'Fresh content',
        'select_all' => true,
        'search' => 'example',
        'exclude_domain_ids' => ['api_1:10', 'api_2:20'],
    ]);

    expect($validator->passes())->toBeTrue();
});

test('bulk update domains content request requires content', function (): void {
    $validator = bulkUpdateDomainsContentValidator([
        'domain_ids' => ['api_1:10'],
    ]);

    expect($validator->fails())->toBeTrue()
        ->and($validator->errors()->has('content'))->toBeTrue();
});

test('bulk update domains content request limits content and search length', function (): void {
    $validator = bulkUpdateDomainsContentValidator([
        'content' => str_repeat('a', 500001),
        'search' => str_repeat('s', 256),
        'domain_ids' => ['api_1:10'],
    ]);

    expect($validator->fails())->toBeTrue()
        ->and($validator->errors()->has('content'))->toBeTrue()
        ->and($validator->errors()->has('search'))->toBeTrue();
});

test('bulk update domains content request requires at least one domain id when select all is false', function (): void {
    $validator = bulkUpdateDomainsContentValidator([
        'content' => 'Fresh content',
    ]);

    expect($validator->fails())->toBeTrue()
        ->and($validator->errors()->has('domain_ids'))->toBeTrue();
});

test('bulk update domains content request rejects domain ids when select all is true', function (): void {
    $validator = bulkUpdateDomainsContentValidator([
        'content' => 'Fresh content',
        'select_all' => true,
        'domain_ids' => ['api_1:10'],
    ]);

    expect($validator->fails())->toBeTrue()
        ->and($validator->errors()->has('domain_ids'))->toBeTrue();
});

test('bulk update domains content request rejects exclusions without select all', function (): void {
    $validator = bulkUpdateDomainsContentValidator([
        'content' => 'Fresh content',
        'domain_ids' => ['api_1:10'],
        'exclude_domain_ids' => ['api_2:20'],
    ]);

    expect($validator->fails())->toBeTrue()
        ->and($validator->errors()->has('exclude_domain_ids'))->toBeTrue();
});

test('bulk update domains content request validates composite id formats', function (): void {
    $validator = bulkUpdateDomainsContentValidator([
        'content' => 'Fresh content',
        'domain_ids' => ['api_3:10', 'api_1:not-number'],
        'exclude_domain_ids' => ['network:20'],
        'select_all' => true,
    ]);

    expect($validator->fails())->toBeTrue()
        ->and($validator->errors()->has('domain_ids.0'))->toBeTrue()
        ->and($validator->errors()->has('domain_ids.1'))->toBeTrue()
        ->and($validator->errors()->has('exclude_domain_ids.0'))->toBeTrue();
});

test('bulk update domains content request validates boolean and array fields', function (): void {
    $validator = bulkUpdateDomainsContentValidator([
        'content' => 'Fresh content',
        'select_all' => 'definitely',
        'domain_ids' => 'api_1:10',
        'exclude_domain_ids' => 'api_2:20',
    ]);

    expect($validator->fails())->toBeTrue()
        ->and($validator->errors()->has('select_all'))->toBeTrue()
        ->and($validator->errors()->has('domain_ids'))->toBeTrue()
        ->and($validator->errors()->has('exclude_domain_ids'))->toBeTrue();
});

