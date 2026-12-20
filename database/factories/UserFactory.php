<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            'address' => fake()->streetAddress(),
            'phone_number' => '+5255'.fake()->unique()->numerify('########'),
            'role' => 'user',
            'is_confirmed' => true,
            'is_suspended' => false,
            'is_inactive' => false,
        ];
    }

    public function admin(): static
    {
        return $this->state(fn () => ['role' => 'admin']);
    }

    /** Vigilador con un documento ya aprobado: puede recibir ofertas. */
    public function vigilador(): static
    {
        return $this->state(fn () => ['role' => 'vigilador'])
            ->afterCreating(function (\App\Models\User $user) {
                $user->documents()->create(['file_path' => 'ine.jpg', 'type' => \App\Models\Document::IDENTIFICACION, 'verified' => true]);
            });
    }

    /** Vigilador con el expediente completo: puede hacer rondines (Fase 2). */
    public function vigiladorConExpediente(): static
    {
        return $this->state(fn () => [
            'role' => 'vigilador',
            'phone_verified' => true,
            'contacto_emergencia_nombre' => 'María Pérez',
            'contacto_emergencia_telefono' => '5512345678',
        ])->afterCreating(function (\App\Models\User $user) {
            foreach (\App\Models\User::DOCUMENTOS_EXPEDIENTE as $tipo) {
                $user->documents()->create(['file_path' => 'doc.jpg', 'type' => $tipo, 'verified' => true]);
            }
        });
    }

    public function unconfirmed(): static
    {
        return $this->state(fn () => ['is_confirmed' => false]);
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}
