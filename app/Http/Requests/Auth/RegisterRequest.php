<?php
 
namespace App\Http\Requests\Auth;
 
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;
 
class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }
 
    protected function prepareForValidation(): void
    {
        $this->merge([
            'email' => strtolower(trim((string) $this->input('email'))),
            'name'  => trim((string) $this->input('name')),
        ]);
    }
 
    public function rules(): array
    {
        return [
            'name'     => ['required', 'string', 'max:255'],
            // No unique rule: telling people "this email is taken" reveals who has an account.
            // The controller handles existing addresses without saying so.
            'email'    => ['required', 'string', 'email:rfc', 'max:255'],
            'password' => [
                'required',
                'confirmed', // expects password_confirmation
                Password::min(8)->letters()->mixedCase()->numbers()->symbols()->uncompromised(),
            ],
        ];
    }
}
 