<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class NewPasswordCreateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }
}
