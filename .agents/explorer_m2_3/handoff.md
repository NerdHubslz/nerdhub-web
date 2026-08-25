# Handoff Report — M2 Public Modules QA & Test Strategy

> **Agent:** Explorer 3 (M2 Public Modules QA & Test Strategy)  
> **Target Audience:** Orchestrator & Milestone 2 Implementers  
> **Date:** 2026-08-25T17:52:00Z  

---

## 1. Observation

Durante a investigação detalhada dos módulos públicos do NerdHub Web e da infraestrutura de testes Pest v4 / PHPUnit, observamos os seguintes pontos no código-fonte e na execução:

1. **Infraestrutura de Testes e Erros de Ambiente:**
   - Execução de `./vendor/bin/pest tests/Feature/SecurityTest.php`:
     ```text
     FAILED Tests\Feature\SecurityTest > unauthenticated... MissingAppKeyException
     No application encryption key has been specified.
     at vendor/laravel/framework/src/Illuminate/Encryption/EncryptionServiceProvider.php:83
     ```
     `phpunit.xml` (linhas 20-34) define variáveis de ambiente de teste (`DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:`), porém não define `<env name="APP_KEY" .../>`.
   - Execução de `./vendor/bin/pest tests/Feature/NavigationTest.php` com `APP_KEY` fornecida:
     ```text
     Vite manifest not found at: /home/bruno/Projetos/nerdhub-web/public/build/manifest.json
     (View: /home/bruno/Projetos/nerdhub-web/resources/views/layouts/app.blade.php)
     ```
     O layout `resources/views/layouts/app.blade.php` (linha 18) contém `@vite(['resources/css/app.css', 'resources/js/app.js'])`.
   - Execução de `./vendor/bin/pest tests/Feature/AdversarialM1Test.php`:
     ```text
     ERROR Test case [Tests\TestCase] can not be used. The folder [/home/bruno/Projetos/nerdhub-web/tests/Feature/AdversarialM1Test.php] already uses the test case [Tests\TestCase].
     ```
     `tests/Pest.php` (linhas 14-16) declara `pest()->extend(Tests\TestCase::class)->in('Feature');`, enquanto `tests/Feature/AdversarialM1Test.php` (linha 12) declara `uses(TestCase::class, RefreshDatabase::class);`.
   - Execução de `./vendor/bin/pest tests/Feature/EducatorTest.php` com `APP_KEY`:
     ```text
     MassAssignmentException: Add [name] to fillable property to allow mass assignment on [App\Models\Role].
     ```
     `app/Models/Role.php` (linhas 1-20) não declara `$fillable`.

2. **Módulo de Notícias (`NewsController` & `News`):**
   - `app/Http/Controllers/NewsController.php` (linhas 18-30): suporta busca por `?category={slug}`, realiza `$query->paginate(10)` e carrega `$categories = Category::withCount('news')->get()`.
   - `app/Models/News.php` (linhas 23-53): define `author()`, `category()`, `getExcerptAttribute()` (150 caracteres) e `getHtmlContentAttribute()`.
   - `resources/views/news/index.blade.php`: renderiza sidebar com contagem de categorias e lista paginada com link de retorno quando vazia.

3. **Módulo de Eventos (`EventController` & `Event`):**
   - `app/Http/Controllers/EventController.php` (linhas 10-27): separa `$upcomingEvents` (`start_time >= now()` ordenado por `start_time ASC`) e `$pastEvents` (`start_time < now()` ordenado por `start_time DESC`).
   - `routes/web.php` (linhas 18-19): `Route::get('/events/{event:slug}', [EventController::class, 'show'])->name('events.show');`.

4. **Módulo de Educadores (`EducatorController`):**
   - `app/Http/Controllers/EducatorController.php` (linhas 9-25): filtra usuários com role `Educador`, isola o `$coordinator` via `position LIKE '%Coordenad%'`, e exclui o coordenador da listagem `$educators` paginada em 10 itens.

5. **Módulo PodPink (`PodpinkController` & `YoutubeService`):**
   - `app/Http/Controllers/PodpinkController.php` (linhas 13-19): injeta `YoutubeService` e chama `getLatestVideos(4)`.
   - `app/Services/YoutubeService.php` (linhas 28-142): implementa cache de 12 horas (`43200`s), fallback defensivo retornando `[]` quando as credenciais não existem ou ocorrem exceções na API externa v3 do YouTube (`channels` e `playlistItems`).
   - `resources/views/podpink.blade.php` e `resources/views/components/youtube/video-list.blade.php`: renderizam as apresentadoras Jhenefer Amorim e Alynne Porto e exibem "Nenhum vídeo encontrado no momento." caso `$videos` esteja vazio.

6. **Módulo de Projetos LTD (`ProjectController` & `Project`):**
   - `app/Http/Controllers/ProjectController.php` (linhas 8-20): `index()` e `show(Project $project)`.
   - `PROJECT.md` (linhas 49-59): define o contrato de filtro `?status={all|in-progress|completed}` e a relação `$project->users()` BelongsToMany com contagem real de membros.

7. **Páginas Institucionais (`AtleticaController` & `AboutController`):**
   - `PROJECT.md` (linhas 60-64): rotas `/atletica` e `/sobre` mapeadas para `AtleticaController` e `AboutController`.
   - `old/atletica.html.twig` e `old/sobre.html.twig`: contêm todo o texto original, histórico da Atlética Chronos, missão e listagem dos 5 desenvolvedores discentes (Bruno, Filipe, Jhenefer, Gabriel, Nicacio).

---

## 2. Logic Chain

1. **Da Observação 1 (Erros de infraestrutura):**
   - A adição de `<env name="APP_KEY" .../>` no `phpunit.xml` elimina o `MissingAppKeyException`.
   - A inclusão de `$this->withoutVite()` no hook `beforeEach()` de `tests/Pest.php` para `Feature` desativa a exigência de assets compilados durante testes de renderização de Blade, permitindo testar todas as rotas públicas de forma limpa e rápida.
   - A remoção da linha redundante `uses(TestCase::class, RefreshDatabase::class);` em `AdversarialM1Test.php` sana o conflito interno do Pest v4.
   - A definição de `protected $fillable = ['name', 'description'];` em `Role.php` sana o `MassAssignmentException`.

2. **Das Observações 2 a 7 (Contratos dos Módulos Públicos):**
   - Cada um dos 6 módulos públicos possui comportamento bem definido e passível de testes unitários/feature isolados em memória com SQLite `:memory:`.
   - Para Notícias: a cobertura deve cobrir rota 200, paginação (10 itens), filtro por categoria (`?category=slug`), 404 em slug inexistente e sidebar com contagens.
   - Para Eventos: a cobertura deve validar segregação de eventos futuros vs passados, ordenações temporais (`ASC` para futuros, `DESC` para passados), visualização por slug e 404.
   - Para Educadores: a cobertura deve validar filtro por role `Educador`, isolamento e destaque do Coordenador, e paginação dos demais professores.
   - Para PodPink: o teste deve utilizar `Http::fake()` para validar a renderização correta dos cards de vídeo do YouTube, validar o cache de 12 horas e o fallback quando não há chaves configuradas.
   - Para Projetos LTD: a cobertura deve testar o filtro por `?status=in-progress` e `?status=completed`, detalhe de projeto, 404 e contagem real de membros (`users()`).
   - Para Páginas Institucionais: a cobertura deve testar as rotas `/atletica` e `/sobre`, verificando status 200 e a presença dos elementos de conteúdo essenciais.

---

## 3. Caveats

- **Ambiente de Testes sem Conexão Externa:** O teste do `PodpinkTest.php` **nunca deve fazer requisições HTTP reais** para `googleapis.com`. O uso de `Http::fake()` é obrigatório para manter os testes idempotentes, rápidos e funcionais em ambientes isolados de CI/Sandbox.
- **Implementação do Filtro em ProjectController:** O `ProjectController::index` atualmente retorna `Project::all()`. Para que os testes de filtro de projetos passem com 100% de sucesso, o implementador deve aplicar o filtro por `status` conforme especificado no `PROJECT.md`.
- **Implementação dos Controllers Institucionais:** `AtleticaController` e `AboutController` devem ser criados com suas respectivas views Blade e registrados em `routes/web.php`.

---

## 4. Conclusion

A estratégia de testes para todos os módulos públicos do NerdHub Web está completamente estruturada em 41 casos de teste distribuídos em 6 arquivos de Feature:
- `tests/Feature/NewsTest.php` (8 testes)
- `tests/Feature/EventTest.php` (7 testes)
- `tests/Feature/EducatorTest.php` (6 testes)
- `tests/Feature/PodpinkTest.php` (6 testes)
- `tests/Feature/ProjectTest.php` (8 testes)
- `tests/Feature/InstitutionalPagesTest.php` (6 testes)

O relatório detalhado com a arquitetura completa e código de referência está disponível em `.agents/explorer_m2_3/analysis.md`.

---

## 5. Verification Method

Para verificar de forma independente e reproduzível após a implementação do M2:

1. **Ajustes de Infraestrutura Pré-Requisitos:**
   - Garantir `APP_KEY` no `phpunit.xml`.
   - Garantir `$this->withoutVite()` no `tests/Pest.php`.
   - Garantir `$fillable` no `app/Models/Role.php`.

2. **Executar a Suíte de Módulos Públicos:**
   ```bash
   ./vendor/bin/pest tests/Feature/NewsTest.php
   ./vendor/bin/pest tests/Feature/EventTest.php
   ./vendor/bin/pest tests/Feature/EducatorTest.php
   ./vendor/bin/pest tests/Feature/PodpinkTest.php
   ./vendor/bin/pest tests/Feature/ProjectTest.php
   ./vendor/bin/pest tests/Feature/InstitutionalPagesTest.php
   ```

3. **Executar a Suíte Completa:**
   ```bash
   php artisan test
   ```
   **Critério de Sucesso:** 100% dos testes aprovados (`PASS`), 0 falhas, 0 warnings.
