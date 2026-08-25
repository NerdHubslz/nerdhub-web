# Handoff Report — Milestone 2 (M2 - LTD Module & Role Model Explorer)

**De:** Explorer 1 — M2 (LTD Module & Role Model Explorer)  
**Para:** Orchestrator (`parent`)  
**Data:** 2026-08-25T17:53:00Z  
**Status:** Hard Handoff (Investigation & Architecture Complete)  

---

## 1. Observation

1. **`app/Http/Controllers/ProjectController.php` (Linhas 10-14):**
   ```php
   function index(Request $request)
   {
       $projects = Project::all();
       return view('ltd.index', compact('projects'));
   }
   ```
   *Observação:* `Project::all()` retorna todos os registros do banco de forma indiscriminada, ignorando o parâmetro `$request->query('status')`. Não utiliza eager loading (`with('users')`), gerando N+1 queries nas views.

2. **`resources/views/ltd/index.blade.php` (Linhas 42-49):**
   ```blade
   <div class="flex items-center gap-2">
       <span class="text-sm text-gray-500 dark:text-gray-400">Filtrar por:</span>
       <select class="rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 text-sm focus:ring-brand-blue focus:border-brand-blue">
           <option value="all">Todos os projetos</option>
           <option value="in-progress">Em andamento</option>
           <option value="completed">Concluídos</option>
       </select>
   </div>
   ```
   *Observação:* O elemento `<select>` é puramente estático (sem `onchange`, sem `<form>`) e não possui marcação dinâmica de `selected` baseada no valor de `request('status')`.

3. **`resources/views/ltd/show.blade.php` (Linhas 86-101):**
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
   *Observação:* A view tenta ler `$project->member_count` (inexistente) e gera avatares fictícios com nomes genéricos `Membro 1` em vez de consultar a relação real `$project->users`.

4. **`app/Models/Role.php` (Linhas 10-19):**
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
   *Observação:* A classe `Role` não define a propriedade `protected $fillable`.
   *Erro Verbatim observado durante execução de testes:*
   `Illuminate\Database\Eloquent\MassAssignmentException: Add [name] to fillable property to allow mass assignment on [App\Models\Role].`

5. **`app/Models/Project.php` (Linhas 13-26):**
   *Observação:* Falta a coluna `client_name` no array `$fillable` e não há o accessor `getMemberCountAttribute()`.

6. **Infraestrutura de Testes do Pest v4 (`tests/Pest.php` Linhas 14-16):**
   ```php
   pest()->extend(Tests\TestCase::class)
       ->use(Illuminate\Foundation\Testing\RefreshDatabase::class)
       ->in('Feature');
   ```
   *Observação:* Toda a pasta `tests/Feature/` já está vinculada a `TestCase` e `RefreshDatabase` globalmente. Novos arquivos de teste em `tests/Feature/` não devem chamar `uses(TestCase::class)`.

---

## 2. Logic Chain

1. **A partir da Observação 1 e 2:**
   Para que o filtro por status funcione dinamicamente ponta a ponta:
   - O `<select>` em `ltd/index.blade.php` deve disparar navegação via JavaScript `onchange` redirecionando para `{{ route('ltd') }}?status=${value}` (ou omitindo `status` se for `all`).
   - O `ProjectController@index` deve inspecionar `$request->query('status')` e aplicar `$query->where('status', 'Em andamento')` (para `in-progress` ou `Em andamento`) e `$query->where('status', 'Concluído')` (para `completed` ou `Concluído`).
   - O eager loading com `Project::with('users')` garante que as consultas de membros não causem sobrecarga N+1 no banco de dados.

2. **A partir da Observação 3 e 5:**
   - Como `Project` e `User` possuem relacionamento Many-to-Many via tabela `project_user`, a view `ltd/show.blade.php` deve iterar diretamente sobre a coleção `$project->users`.
   - Para cada membro, deve-se extrair o avatar real (`$member->avatar`) com fallback seguro para UI-Avatars com o nome real do membro (`urlencode($member->name)`), exibindo também seu nome completo e cargo/posição (`$member->position`).
   - A contagem precisa ser obtida via `$project->users->count()` ou pelo accessor `$project->member_count`.

3. **A partir da Observação 4:**
   - Adicionando `protected $fillable = ['name', 'description'];` no modelo `Role`, as invocações `Role::create(['name' => '...'])` passam a ser permitidas pelo Eloquent, eliminando a exceção `MassAssignmentException` e permitindo a execução saudável das factories e testes.

4. **A partir da Observação 6:**
   - A criação de `tests/Feature/ProjectTest.php` utilizando a sintaxe nativa do Pest v4 sem chamadas redundantes a `uses()` cobrirá com precisão todos os 11 cenários de teste necessários para o Milestone 2.

---

## 3. Caveats

- **Status adicionais de projeto:** Caso novos status sejam inseridos futuramente (ex: `Planejamento`, `Cancelado`), o switch do controller já suporta extensão sem quebras.
- **Ambiente de assets Vite:** Em ambientes de teste locais, é necessário que o `public/build/manifest.json` esteja gerado (via `npm run build`) para testes que renderizam layouts Blade completos com `@vite`.

---

## 4. Conclusion

A investigação técnica do Milestone 2 (LTD Module & Role Model) está 100% concluída. Todas as alterações necessárias foram diagnosticadas, projetadas e documentadas com código pronto para aplicação pelo Worker de implementação:
1. `ProjectController.php`: Adicionar filtro flexível por query param `?status=` e eager loading de `users`.
2. `ltd/index.blade.php`: Adicionar `onchange` dinâmico e retenção do estado `selected` nas opções.
3. `ltd/show.blade.php`: Substituir mock genérico por iteração de membros reais de `$project->users` com avatares e nomes.
4. `app/Models/Role.php`: Adicionar `protected $fillable = ['name', 'description'];`.
5. `app/Models/Project.php`: Adicionar `client_name` ao `$fillable` e accessor `getMemberCountAttribute()`.
6. `tests/Feature/ProjectTest.php`: Criar suíte completa de 11 casos de teste com Pest PHP.

---

## 5. Verification Method

Para verificar a integridade da implementação:

1. **Inspecionar os Arquivos Modificados:**
   - `app/Http/Controllers/ProjectController.php` (métodos `index` e `show`)
   - `resources/views/ltd/index.blade.php` (dropdown de filtro)
   - `resources/views/ltd/show.blade.php` (seção de participantes)
   - `app/Models/Role.php` (propriedade `$fillable`)
   - `app/Models/Project.php` (propriedade `$fillable` e accessor `member_count`)
   - `tests/Feature/ProjectTest.php` (nova suíte de testes)

2. **Executar os Testes Automatizados:**
   ```bash
   php artisan test tests/Feature/ProjectTest.php
   php artisan test
   ```

3. **Condições de Invalidação:**
   - Se `GET /ltd?status=in-progress` retornar projetos com status `'Concluído'`.
   - Se `GET /ltd?status=completed` retornar projetos com status `'Em andamento'`.
   - Se `Role::create(['name' => 'Test'])` lançar `MassAssignmentException`.
   - Se `GET /ltd/{project}` exibir o texto fixo `"Membro 1"` ao invés dos nomes dos usuários reais associados.
