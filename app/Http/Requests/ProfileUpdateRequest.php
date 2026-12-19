<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique(User::class)->ignore($this->user()->id),
            ],
            // Datos del expediente del guardia (Fase 2). Son opcionales para
            // vecinos; para un vigilador son requisito antes de hacer rondines.
            'sobrenombre' => ['nullable', 'string', 'max:40'],
            'contacto_emergencia_nombre' => ['nullable', 'string', 'max:120'],
            'contacto_emergencia_telefono' => ['nullable', 'string', 'max:20', 'regex:/^\+?[0-9 ()-]{8,20}$/'],
        ];
    }

    public function messages(): array
    {
        return [
            'contacto_emergencia_telefono.regex' => 'Escribe un teléfono válido, por ejemplo 55 1234 5678.',
        ];
    }
}
