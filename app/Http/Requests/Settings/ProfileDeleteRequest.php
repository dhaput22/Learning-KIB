<?php

namespace App\Http\Requests\Settings;

use App\Concerns\PasswordValidationRules;
use App\Enums\Role;
use App\Models\User;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class ProfileDeleteRequest extends FormRequest
{
    use PasswordValidationRules;

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'password' => $this->currentPasswordRules(),
        ];
    }

    /** @return array<int, Closure(Validator): void> */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isEmpty() && $this->isLastAdmin()) {
                    $validator->errors()->add('password', 'Ini satu-satunya akun admin, jadi tidak bisa dihapus. Buat admin lain dulu di menu Guru & Admin.');
                }
            },
        ];
    }

    private function isLastAdmin(): bool
    {
        return $this->user()->isAdmin()
            && User::where('role', Role::Admin)->whereKeyNot($this->user()->id)->doesntExist();
    }
}
