<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\News;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\News>
 */
class NewsFactory extends Factory
{
    protected $model = News::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $titulo = $this->faker->sentence(4);

        return [
            'titulo' => $titulo,
            'slug' => Str::slug($titulo),
            'conteudo' => $this->faker->paragraph(5),
            'imagem_url' => 'https://picsum.photos/seed/' . $this->faker->uuid . '/800/600',
            'autor' => User::factory(),
            'category_id' => Category::factory(),
        ];
    }
}

