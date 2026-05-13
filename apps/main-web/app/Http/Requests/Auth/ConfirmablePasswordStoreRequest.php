<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class ConfirmablePasswordStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }
}
