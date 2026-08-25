# Relatório de Análise Técnica — Milestone 2 (LTD Module & Role Model)

**Autor:** Explorer 1 — M2 (LTD Module & Role Model Explorer)  
**Data:** 2026-08-25  
**Contexto:** NerdHub Web — Portal da Comunidade NerdHub Estácio  
**Alvo:** `ProjectController`, `Project`, `Role`, `ltd/index.blade.php`, `ltd/show.blade.php`, `project-card.blade.php` e `tests/Feature/ProjectTest.php`.

---

## 1. Visão Geral e Contexto Educativo (Para o Desenvolvedor Júnior)

Fala, dev! Como um dev sênior te orientando, vamos entender o quadro geral antes de colocar a mão na massa:

No ecossistema do **NerdHub Web**, o módulo **LTD (Laboratório de Transformação Digital)** é a vitrine pública onde a comunidade e visitantes conhecem os projetos desenvolvidos pelos alunos extensionistas.

Ao investigar o código legado, encontramos três pontos críticos que precisam de refatoração e uma melhoria de robustez:
1. **Filtro de Projetos Inoperante:** O dropdown de status na listagem de projetos (`/ltd`) era apenas um HTML estático sem comportamento dinâmico. Além disso, o controller buscava sempre todos os registros (`Project::all()`), ignorando qualquer filtro via URL (`?status=...`).
2. **Membros Fake na Página de Detalhes:** A página de detalhes do projeto (`/ltd/{project}`) exibia avatares fictícios (`Membro 1`, `Membro 2`) e tentava ler um atributo `$project->member_count` inexistente, em vez de consultar o relacionamento Many-to-Many real `$project->users`.
3. **MassAssignmentException no Modelo `Role`:** O modelo Eloquent `Role` não possuía a propriedade `$fillable` configurada. Ao tentar executar `Role::create(['name' => '...'])`, o Laravel bloqueia a criação por proteção contra Mass Assignment, disparando uma exceção crítica.
4. **Ausência de Suíte de Testes para Projetos:** O arquivo `tests/Feature/ProjectTest.php` ainda não existia para garantir a regressão zero de todas essas regras.

Abaixo está o detalhamento técnico de cada componente analisado e as propostas de implementação passo a passo.

---

## 2. Diagnóstico Detalhado do Código Atual

### 2.1. `app/Http/Controllers/ProjectController.php`
- **Código Atual:**
  ```php
  public function index(Request $request)
  {
      $projects = Project::all();
      return view('ltd.index', compact('projects'));
  }

  public function show(Project $project)
  {
      return view('ltd.show', compact('project'));
  }
  ```
- **Problemas Identificados:**
  1. `index()` não processa `$request->query('status')`.
  2. Não utiliza eager loading (`with('users')`), o que gera o clássico problema de consulta **N+1** ao renderizar os cards de projeto que consultam a contagem de membros.
  3. `show()` não faz `$project->load('users')` prévio para carregar os participantes associados.

---

### 2.2. `resources/views/ltd/index.blade.php`
- **Código Atual (Trecho do Dropdown):**
  ```html
  <div class="flex items-center gap-2">
      <span class="text-sm text-gray-500 dark:text-gray-400">Filtrar por:</span>
      <select class="rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 text-sm focus:ring-brand-blue focus:border-brand-blue">
          <option value="all">Todos os projetos</option>
          <option value="in-progress">Em andamento</option>
          <option value="completed">Concluídos</option>
      </select>
  </div>
  ```
- **Problemas Identificados:**
  1. O `<select>` não tem listener de evento (`onchange`) nem formulário para submeter a requisição GET para `/ltd?status=...`.
  2. Nenhuma das opções possui a diretiva `selected` para manter o valor ativo após a navegação.

---

### 2.3. `resources/views/ltd/show.blade.php`
- **Código Atual (Trecho de Membros):**
  ```blade
  <div class="bg-gray-50 dark:bg-gray-700/50 rounded-xl p-6 border border-gray-100 dark:border-gray-700 mb-10">
      <div class="flex items-center gap-4">
          <div class="flex -space-x-3 overflow-hidden">
              @for($i = 0; $i < min($project->member_count, 5); $i++)
                  <img class="inline-block h-12 w-12 rounded-full ring-2 ring-white dark:ring-gray-800" src="https://ui-avatars.com/api/?name=Membro+{{ $i+1 }}&color=7F9CF5&background=EBF4FF" alt="">
              @endfor
          </div>
          <div>
              <p class="text-lg font-bold text-gray-800 dark:text-white">{{ $project->member_count }} Participantes</p>
              <p class="text-sm text-gray-500 dark:text-gray-400 text-brand-blue font-bold">LTD & Extensionistas</p>
          </div>
      </div>
  </div>
  ```
- **Problemas Identificados:**
  1. `$project->member_count` é `null` (não existe coluna nem accessor no model), fazendo o loop `@for` nunca rodar ou quebrar com erro se for tratado como número.
  2. Os avatares eram gerados com nome genérico `Membro 1`, ignorando os usuários vinculados na tabela pivot `project_user`.
  3. Não lista os nomes e cargos reais dos membros associados.

---

### 2.4. `app/Models/Project.php`
- **Problemas Identificados:**
  1. A coluna `client_name` (presente na migration `2025_12_05_150758_create_projects_table.php`) não estava listada no array `$fillable`.
  2. Falta de um accessor `getMemberCountAttribute()` para encapsular o cálculo de contagem de membros via relação `$this->users()`.

---

### 2.5. `app/Models/Role.php`
- **Código Atual:**
  ```php
  class Role extends Model
  {
      use HasFactory;

      public function users(): BelongsToMany
      {
          return $this->belongsToMany(User::class);
      }
  }
  ```
- **Problema Crítico:**
  Ausência de `protected $fillable = ['name', 'description'];`. Quando qualquer teste ou controller invoca `Role::create(['name' => 'Educador'])`, o Eloquent lança `Illuminate\Database\Eloquent\MassAssignmentException: Add [name] to fillable property to allow mass assignment on [App\Models\Role].`.

---

## 3. Especificação da Arquitetura e Soluções Propostas

### 3.1. Solução 1: `ProjectController.php` (Filtragem e Eager Loading)
O controller deve aplicar a lógica de filtro de forma flexível e performática:

```php
<?php

namespace App\Http\Controllers;

use App\Models\Project;
use Illuminate\Http\Request;

class ProjectController extends Controller
{
    public function index(Request $request)
    {
        $query = Project::with('users');

        $status = $request->query('status');

        if ($status === 'in-progress' || $status === 'Em andamento') {
            $query->where('status', 'Em andamento');
        } elseif ($status === 'completed' || $status === 'Concluído') {
            $query->where('status', 'Concluído');
        } elseif ($status === 'planning' || $status === 'Planejamento') {
            $query->where('status', 'Planejamento');
        }

        $projects = $query->latest()->get();

        return view('ltd.index', compact('projects'));
    }

    public function show(Project $project)
    {
        $project->load('users');

        return view('ltd.show', compact('project'));
    }
}
```

*Por que isso é bom?*
- Suporta tanto os slugs semânticos da URL (`in-progress`, `completed`, `planning`) quanto o nome direto do status em português (`Em andamento`, `Concluído`).
- Caso `status` venha `null` ou `all`, retorna todos os registros.
- `with('users')` e `$project->load('users')` eliminam consultas N+1 ao banco.

---

### 3.2. Solução 2: `resources/views/ltd/index.blade.php` (UI do Filtro)
Adicionar `onchange` nativo e verificação de valor selecionado:

```blade
<div class="flex items-center gap-2">
    <label for="status-filter" class="text-sm text-gray-500 dark:text-gray-400">Filtrar por:</label>
    <select id="status-filter"
            onchange="window.location.href = '{{ route('ltd') }}' + (this.value !== 'all' ? '?status=' + this.value : '')"
            class="rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 text-sm focus:ring-brand-blue focus:border-brand-blue">
        <option value="all" {{ request('status') == 'all' || !request('status') ? 'selected' : '' }}>Todos os projetos</option>
        <option value="in-progress" {{ request('status') == 'in-progress' || request('status') == 'Em andamento' ? 'selected' : '' }}>Em andamento</option>
        <option value="completed" {{ request('status') == 'completed' || request('status') == 'Concluído' ? 'selected' : '' }}>Concluídos</option>
    </select>
</div>
```

---

### 3.3. Solução 3: `resources/views/ltd/show.blade.php` (Renderização Real de Membros)
Renderizar dados reais de `$project->users`:

```blade
<h2 class="text-2xl font-bold text-gray-800 dark:text-white mb-6 flex items-center gap-2">
    <svg class="w-6 h-6 text-brand-blue dark:text-brand-green" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
    Equipe e Participantes
</h2>
<div class="bg-gray-50 dark:bg-gray-700/50 rounded-xl p-6 border border-gray-100 dark:border-gray-700 mb-10">
    <div class="flex items-center gap-4 mb-4">
        <div class="flex -space-x-3 overflow-hidden">
            @forelse($project->users->take(5) as $member)
                @php
                    $avatarUrl = $member->avatar 
                        ? asset('storage/' . $member->avatar) 
                        : 'https://ui-avatars.com/api/?name=' . urlencode($member->name) . '&color=7F9CF5&background=EBF4FF';
                @endphp
                <img class="inline-block h-12 w-12 rounded-full ring-2 ring-white dark:ring-gray-800 object-cover" 
                     src="{{ $avatarUrl }}" 
                     alt="{{ $member->name }}"
                     title="{{ $member->name }}">
            @empty
                <div class="h-12 w-12 rounded-full bg-gray-200 dark:bg-gray-600 flex items-center justify-center text-gray-500 dark:text-gray-300">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                </div>
            @endforelse
        </div>
        <div>
            <p class="text-lg font-bold text-gray-800 dark:text-white">{{ $project->users->count() }} {{ $project->users->count() === 1 ? 'Participante' : 'Participantes' }}</p>
            <p class="text-sm text-gray-500 dark:text-gray-400 text-brand-blue font-bold">LTD & Extensionistas</p>
        </div>
    </div>

    @if($project->users->isNotEmpty())
        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3 pt-4 border-t border-gray-200 dark:border-gray-600">
            @foreach($project->users as $member)
                <div class="flex items-center gap-3 p-2 bg-white dark:bg-gray-800 rounded-lg shadow-sm">
                    @php
                        $memberAvatar = $member->avatar 
                            ? asset('storage/' . $member->avatar) 
                            : 'https://ui-avatars.com/api/?name=' . urlencode($member->name) . '&color=7F9CF5&background=EBF4FF';
                    @endphp
                    <img class="h-10 w-10 rounded-full object-cover ring-1 ring-gray-200 dark:ring-gray-700" 
                         src="{{ $memberAvatar }}" 
                         alt="{{ $member->name }}">
                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-semibold text-gray-800 dark:text-white truncate">{{ $member->name }} {{ $member->last_name }}</p>
                        <p class="text-xs text-gray-500 dark:text-gray-400 truncate">{{ $member->position ?? 'Membro LTD' }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    @else
        <p class="text-sm text-gray-500 dark:text-gray-400 italic">Nenhum participante vinculado a este projeto no momento.</p>
    @endif
</div>
```

---

### 3.4. Solução 4: `app/Models/Role.php` (Fillable)
```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Role extends Model
{
    /** @use HasFactory<\Database\Factories\RoleFactory> */
    use HasFactory;

    protected $fillable = [
        'name',
        'description',
    ];

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class);
    }
}
```

---

### 3.5. Solução 5: `app/Models/Project.php` (Accessor e Fillable)
```php
    protected $fillable = [
        'name',
        'description',
        'url',
        'github_url',
        'status',
        'client_type',
        'client_name',
        'start_date',
        'technologies',
        'progress',
        'image',
        'gallery',
        'documents',
    ];

    public function getMemberCountAttribute(): int
    {
        return $this->relationLoaded('users') ? $this->users->count() : $this->users()->count();
    }
```

---

## 4. Plano de Implementação e Casos de Teste (`tests/Feature/ProjectTest.php`)

Para atender ao **Tier 1, Tier 2 e Tier 3** do `TEST_INFRA.md`, a suíte `tests/Feature/ProjectTest.php` deve ser composta pelos seguintes testes em Pest PHP:

### Matriz de Testes Proposta:
1. `test('ltd projects catalog page can be rendered', ...)`
   - Verifica se `GET /ltd` retorna HTTP 200 e contém o título do laboratório.
2. `test('project detail page can be rendered with project information', ...)`
   - Cria um projeto via `Project::factory()->create()` e verifica se `GET /ltd/{project}` retorna HTTP 200 e exibe nome e descrição.
3. `test('project detail returns 404 for non-existent project', ...)`
   - Verifica se `GET /ltd/999999` retorna HTTP 404.
4. `test('ltd displays all projects when no status filter is applied', ...)`
   - Cria 2 projetos 'Em andamento' e 2 'Concluído'; `GET /ltd` exibe todos os 4 nomes.
5. `test('ltd filters projects in progress with slug query param', ...)`
   - Cria projeto em andamento e projeto concluído; `GET /ltd?status=in-progress` exibe o em andamento e `assertDontSee` no concluído.
6. `test('ltd filters completed projects with slug query param', ...)`
   - `GET /ltd?status=completed` exibe apenas projetos concluídos.
7. `test('ltd filters projects with direct portuguese status values', ...)`
   - `GET /ltd?status=Em+andamento` e `GET /ltd?status=Concluído` filtram corretamente.
8. `test('ltd displays empty state when filter matches no projects', ...)`
   - Cria apenas projetos concluídos e filtra por `in-progress`; valida mensagem "Nenhum projeto encontrado."
9. `test('project detail renders real associated members and participant count', ...)`
   - Cria um projeto e vincula 3 usuários via `$project->users()->attach(...)`.
   - Verifica se `GET /ltd/{project}` exibe os nomes dos 3 membros e o texto "3 Participantes".
10. `test('project detail gracefully handles projects with zero members', ...)`
    - Cria projeto sem membros e valida exibição de "0 Participantes" sem quebrar a view.
11. `test('role model allows mass assignment of name and description', ...)`
    - Valida `Role::create(['name' => 'Pesquisador', 'description' => 'Membro do LTD'])` sem lançar `MassAssignmentException`.

---

## 5. Resumo e Próximos Passos
Esta análise fornece todas as especificações exatas (com código pronto para drop-in) para o **Worker M2** implementar as alterações e cobrir todos os testes com 100% de sucesso.
