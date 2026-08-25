# Análise Arquitetural e de Infraestrutura de Dados: Factories e Modelos (Milestone 1)

**Autor:** Explorer 2 (M1 - Database & Factories Explorer)  
**Público-alvo:** Implementador (Junior Dev) & Equipe de Testes  
**Objetivo:** Diagnóstico de falhas de isolamento, projeto de novas factories (`CategoryFactory`, `EventFactory`), correção do `NewsFactory` e enriquecimento de estados (`ProjectFactory`, `RoleFactory`, `UserFactory`) para garantir testes 100% idiopáticos e herméticos com Pest e SQLite `:memory:`.

---

## 1. Visão Geral Didática: O que é "Idiopatia" em Testes de Banco de Dados?

Fala, dev! Quando escrevemos testes automatizados com Laravel e Pest usando `RefreshDatabase` e banco em memória (`:memory:`), cada teste roda em um ambiente completamente limpo e zerado.

Uma **Factory Idiopática** é aquela que:
1. **É autossuficiente:** Se você chamar `News::factory()->create()`, ela deve ser capaz de criar todas as dependências de chaves estrangeiras (`users`, `categories`) sem você precisar pré-popular nada na mão.
2. **Não depende de Seeders ou IDs mágicos:** Nunca assuma que existe um registro com `id = 1` no banco.
3. **Oferece estados expressivos (States):** Permite alterar o comportamento do modelo facilmente (ex: `Event::factory()->upcoming()`, `User::factory()->admin()`).

---

## 2. Diagnóstico dos Problemas Identificados

### 2.1 Bug Crítico em `NewsFactory.php`
- **Arquivo:** `database/factories/NewsFactory.php`
- **Linhas problemáticas:** Linha 15 (`static $user_id = 1;`) e Linha 29 (`"autor" => static::$user_id`).
- **Impacto:** Em testes com `RefreshDatabase`, a tabela `users` inicia vazia. Ao executar `News::factory()->create()`, o SQLite/MySQL tenta inserir `autor = 1`, disparando uma exceção fatal de violação de chave estrangeira (`FOREIGN KEY constraint failed`), quebrando a suíte de testes.
- **Falta de Category:** A tabela `news` possui `category_id` (nullable FK para `categories`), mas a factory atual ignora esse relacionamento, dificultando testes de filtros por categoria em `NewsController`.

### 2.2 Ausência da Trait `HasFactory` em `app/Models/Event.php`
- **Arquivo:** `app/Models/Event.php`
- **Impacto:** O modelo `Event` não declara `use HasFactory;`. Se o desenvolvedor tentar invocar `Event::factory()`, o PHP lançará um erro `BadMethodCallException: Call to undefined method App\Models\Event::factory()`.

### 2.3 Ausência Total de `CategoryFactory.php` e `EventFactory.php`
- **Pastas:** `database/factories/`
- **Impacto:** Não existem definições de factory para `Category` e `Event`. No código legado (`EventSeeder.php` e testes manuais), objetos eram inseridos manualmente via `Model::create()`, impedindo o uso do ecossistema de geração de dados do Laravel/Pest.

### 2.4 Carência de Estados Semânticos em `ProjectFactory.php`, `RoleFactory.php` e `UserFactory.php`
- **`ProjectFactory.php`:** Não define o atributo `status` (necessário para os filtros do Milestone 2: `in-progress` e `completed`).
- **`RoleFactory.php`:** Gera apenas nomes aleatórios com Faker, sem estados fixos para roles vitais do sistema (`Admin`, `Educador`, `Aluno`).
- **`UserFactory.php`:** Não possui métodos de conveniência para criar diretamente usuários com papéis administrativos (`admin()`) ou educadores (`educator()`), forçando os testes a criarem roles e fazerem `attach()` manualmente em todo teste.

---

## 3. Especificação Técnica das Soluções

### 3.1 Correção do Modelo `app/Models/Event.php`
Adicionar a trait `HasFactory` e a devida importação:
```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Event extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'slug',
        'description',
        'start_time',
        'end_time',
        'location',
        'banner_image',
        'registration_link',
    ];

    protected $casts = [
        'start_time' => 'datetime',
        'end_time' => 'datetime',
    ];
}
```

---

### 3.2 Correção de `database/factories/NewsFactory.php`
Substituir o ID fixo por sub-factories (`User::factory()` e `Category::factory()`):
```php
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
        $titulo = fake()->sentence(6);

        return [
            'titulo' => $titulo,
            'slug' => Str::slug($titulo) . '-' . fake()->unique()->numberBetween(100, 9999),
            'conteudo' => fake()->paragraphs(3, true),
            'imagem_url' => fake()->imageUrl(800, 600, 'news', true),
            'autor' => User::factory(),
            'category_id' => Category::factory(),
        ];
    }

    /**
     * Notícia sem categoria vinculada.
     */
    public function withoutCategory(): static
    {
        return $this->state(fn (array $attributes) => [
            'category_id' => null,
        ]);
    }
}
```

---

### 3.3 Criação de `database/factories/CategoryFactory.php`
```php
<?php

namespace Database\Factories;

use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Category>
 */
class CategoryFactory extends Factory
{
    protected $model = Category::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->words(fake()->numberBetween(1, 2), true);

        return [
            'name' => ucfirst($name),
            'slug' => Str::slug($name) . '-' . fake()->unique()->numberBetween(100, 999),
        ];
    }
}
```

---

### 3.4 Criação de `database/factories/EventFactory.php`
```php
<?php

namespace Database\Factories;

use App\Models\Event;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Event>
 */
class EventFactory extends Factory
{
    protected $model = Event::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = fake()->sentence(4);
        $startTime = fake()->dateTimeBetween('+1 days', '+2 months');

        return [
            'title' => $title,
            'slug' => Str::slug($title) . '-' . fake()->unique()->numberBetween(100, 9999),
            'description' => '<p>' . fake()->paragraph(3) . '</p>',
            'start_time' => $startTime,
            'end_time' => (clone $startTime)->modify('+3 hours'),
            'location' => fake()->city() . ', ' . fake()->streetAddress(),
            'banner_image' => null,
            'registration_link' => fake()->url(),
        ];
    }

    /**
     * Evento futuro (próximo).
     */
    public function upcoming(): static
    {
        return $this->state(function (array $attributes) {
            $startTime = fake()->dateTimeBetween('+1 days', '+30 days');
            return [
                'start_time' => $startTime,
                'end_time' => (clone $startTime)->modify('+2 hours'),
            ];
        });
    }

    /**
     * Evento passado (concluído).
     */
    public function past(): static
    {
        return $this->state(function (array $attributes) {
            $startTime = fake()->dateTimeBetween('-60 days', '-1 days');
            return [
                'start_time' => $startTime,
                'end_time' => (clone $startTime)->modify('+2 hours'),
            ];
        });
    }

    /**
     * Evento com banner de imagem.
     */
    public function withBanner(): static
    {
        return $this->state(fn (array $attributes) => [
            'banner_image' => fake()->imageUrl(1200, 600, 'events', true),
        ]);
    }

    /**
     * Evento sem link de inscrição.
     */
    public function withoutRegistration(): static
    {
        return $this->state(fn (array $attributes) => [
            'registration_link' => null,
        ]);
    }
}
```

---

### 3.5 Enriquecimento de `ProjectFactory.php`, `RoleFactory.php` e `UserFactory.php`

#### `database/factories/ProjectFactory.php`:
Adicionar status padrão e estados de filtragem:
```php
<?php

namespace Database\Factories;

use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Project>
 */
class ProjectFactory extends Factory
{
    protected $model = Project::class;

    public function definition(): array
    {
        return [
            'name' => fake()->sentence(3),
            'description' => fake()->paragraph(),
            'status' => 'Em andamento',
            'client_type' => fake()->randomElement(['Curso', 'Empresa', 'Institucional']),
            'start_date' => fake()->date(),
            'technologies' => fake()->randomElements(['React', 'Laravel', 'Tailwind', 'Vue', 'Node.js', 'PostgreSQL'], 3),
            'progress' => fake()->numberBetween(0, 100),
            'image' => 'https://picsum.photos/seed/' . fake()->uuid() . '/800/600',
            'client_name' => fake()->company(),
            'gallery' => [
                'https://picsum.photos/seed/' . fake()->uuid() . '/800/600',
                'https://picsum.photos/seed/' . fake()->uuid() . '/800/600',
            ],
            'documents' => [
                ['name' => 'Especificação Técnica.pdf', 'url' => '#', 'size' => '2.4 MB'],
            ],
        ];
    }

    public function inProgress(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'Em andamento',
            'progress' => 50,
        ]);
    }

    public function completed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'Concluído',
            'progress' => 100,
        ]);
    }

    public function withMembers(int $count = 2): static
    {
        return $this->hasAttached(User::factory()->count($count));
    }
}
```

#### `database/factories/RoleFactory.php`:
```php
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

    public function definition(): array
    {
        return [
            'name' => fake()->unique()->word(),
            'description' => fake()->sentence(),
        ];
    }

    public function admin(): static
    {
        return $this->state(fn (array $attributes) => [
            'name' => 'Admin',
            'description' => 'Administrador do Sistema',
        ]);
    }

    public function educator(): static
    {
        return $this->state(fn (array $attributes) => [
            'name' => 'Educador',
            'description' => 'Professores e Coordenadores do curso',
        ]);
    }

    public function student(): static
    {
        return $this->state(fn (array $attributes) => [
            'name' => 'Aluno',
            'description' => 'Estudantes e membros da comunidade',
        ]);
    }
}
```

#### `database/factories/UserFactory.php`:
Adicionar estados para roles administrativas e docentes:
```php
    public function admin(): static
    {
        return $this->afterCreating(function (\App\Models\User $user) {
            $role = \App\Models\Role::firstOrCreate(
                ['name' => 'Admin'],
                ['description' => 'Administrador do Sistema']
            );
            $user->roles()->syncWithoutDetaching([$role->id]);
        });
    }

    public function educator(?string $position = 'Professor(a)'): static
    {
        return $this->state(fn (array $attributes) => [
            'position' => $position,
            'bio' => fake()->paragraph(),
            'last_name' => fake()->lastName(),
        ])->afterCreating(function (\App\Models\User $user) {
            $role = \App\Models\Role::firstOrCreate(
                ['name' => 'Educador'],
                ['description' => 'Professores e Coordenadores do curso']
            );
            $user->roles()->syncWithoutDetaching([$role->id]);
        });
    }
```

---

## 4. Plano de Testes Automatizados para Validação das Factories

Para que o Implementador valide as factories no CI/CD com Pest, ele deve criar um arquivo de teste dedicado: `tests/Unit/DatabaseFactoriesTest.php`.

### Casos de Teste a Implementar:
1. **`test_news_factory_creates_author_and_category_automatically`**: Verifica que `News::factory()->create()` persiste no banco e popula `autor` e `category_id` válidos.
2. **`test_news_factory_can_create_without_category`**: Verifica `News::factory()->withoutCategory()->create()` com `category_id === null`.
3. **`test_category_factory_generates_valid_unique_categories`**: Cria 5 categorias e valida `name` e `slug`.
4. **`test_event_factory_creates_upcoming_and_past_events`**: Valida que `Event::factory()->upcoming()->create()` tem `start_time > now()` e `Event::factory()->past()->create()` tem `start_time < now()`.
5. **`test_project_factory_states_in_progress_and_completed`**: Valida os estados de `ProjectFactory`.
6. **`test_user_factory_admin_and_educator_states`**: Valida que `User::factory()->admin()->create()` possui a role `Admin` e `User::factory()->educator()->create()` possui a role `Educador`.

---

## 5. Resumo das Tarefas para o Worker Implementador

| Tarefa | Arquivo Alvo | Ação |
|---|---|---|
| 1 | `app/Models/Event.php` | Adicionar `use HasFactory;` |
| 2 | `database/factories/NewsFactory.php` | Remover `$user_id = 1` fixo, usar `User::factory()` e `Category::factory()` |
| 3 | `database/factories/CategoryFactory.php` | Criar nova factory para o modelo `Category` |
| 4 | `database/factories/EventFactory.php` | Criar nova factory para o modelo `Event` com estados `upcoming()` e `past()` |
| 5 | `database/factories/ProjectFactory.php` | Adicionar campo `status` e estados `inProgress()` e `completed()` |
| 6 | `database/factories/RoleFactory.php` | Adicionar estados `admin()`, `educator()`, `student()` |
| 7 | `database/factories/UserFactory.php` | Adicionar estados `admin()`, `educator()` |
| 8 | `tests/Unit/DatabaseFactoriesTest.php` | Criar suite de testes unitários para comprovar 100% de funcionamento |
