<?php

namespace Database\Factories;

use App\Models\Role;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Role>
 */
class RoleFactory extends Factory
{
    protected $model = Role::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => $this->faker->unique()->word,
            'description' => $this->faker->sentence,
        ];
    }

    /**
     * Indicate that the role is Admin.
     */
    public function admin(): static
    {
        return $this->state(fn (array $attributes) => [
            'name' => 'Admin',
            'description' => 'Administrador do sistema',
        ]);
    }

    /**
     * Indicate that the role is Educador.
     */
    public function educator(): static
    {
        return $this->state(fn (array $attributes) => [
            'name' => 'Educador',
            'description' => 'Educador e mentor',
        ]);
    }
}

