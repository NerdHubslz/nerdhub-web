# Handoff Report — Feature & State Survey (Explorer 2)

> **Agent:** Explorer 2 (`.agents/explorer_survey_2`)  
> **Milestone:** Codebase Survey (Features & State)  
> **Timestamp:** 2026-08-25T17:27:00Z  
> **Type:** Hard (Task Complete)

---

## 1. Observation (Observações Diretas)

Durante a investigação exaustiva do repositório `/home/bruno/Projetos/nerdhub-web`, foram constatadas as seguintes evidências diretas no código:

1. **Definição de Rotas Públicas e de Autenticação:**
   - Em `routes/web.php:12-37`:
     - Rota Home: `Route::get('/', [HomeController::class, 'index'])->name('home');` (Linha 12)
     - Rota News: `Route::get('/news', [NewsController::class, 'index'])->name('news.index');` e `Route::get('/news/{news:slug}', [NewsController::class, 'show'])->name('news.show');` (Linhas 15-16)
     - Rota Events: `Route::get('/events', [EventController::class, 'index'])->name('events.index');` e `Route::get('/events/{event:slug}', [EventController::class, 'show'])->name('events.show');` (Linhas 18-19)
     - Rota LTD: `Route::get('/ltd', [ProjectController::class, 'index'])->name('ltd');` e `Route::get('/ltd/{project}', [ProjectController::class, 'show'])->name('ltd.show');` (Linhas 21-22)
     - Rota Educadores: `Route::get('/educadores', [EducatorController::class, 'index'])->name('educators.index');` (Linha 24)
     - Rota PodPink: `Route::get('/podpink', [PodpinkController::class, 'index'])->name('podpink');` (Linha 26)
     - Rota Profile: Linhas 32-35 contêm o comentário `//todo adicionar midware de auth` e declaram `Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');` sem middleware `auth`.
2. **Autorização no Painel Filament:**
   - Em `app/Models/User.php:62-65`:
     ```php
     public function canAccessPanel(Panel $panel): bool
     {
         return true;
     }
     ```
3. **Bug Semântico de HTML no Menu:**
   - Em `resources/views/layouts/navigation.blade.php:22-27`:
     ```html
     <x-nav-link :href="route('ltd')" :active="request()->routeIs('ltd')">
         {{ __('LTD') }}
         <x-nav-link :href="route('podpink')" :active="request()->routeIs('podpink')">
             {{ __('PodPink') }}
         </x-nav-link>
     </x-nav-link>
     ```
4. **Mock / Placeholder na Página LTD:**
   - Em `resources/views/ltd/index.blade.php:44-48`:
     ```html
     <select class="rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 text-sm focus:ring-brand-blue focus:border-brand-blue">
         <option value="all">Todos os projetos</option>
         <option value="in-progress">Em andamento</option>
         <option value="completed">Concluídos</option>
     </select>
     ```
     O `ProjectController.php:10-14` recebe `Request $request` mas executa incondicionalmente `Project::all()` sem tratar query parameters.
5. **Acesso a Propriedade Inexistente em `ltd/show.blade.php`:**
   - Em `resources/views/ltd/show.blade.php:92`:
     ```php
     @for($i = 0; $i < min($project->member_count, 5); $i++)
         <img class="inline-block h-12 w-12 rounded-full ring-2 ring-white dark:ring-gray-800" src="https://ui-avatars.com/api/?name=Membro+{{ $i+1 }}&color=7F9CF5&background=EBF4FF" alt="">
     @endfor
     ```
     O modelo `app/Models/Project.php` possui a relação `public function users(): BelongsToMany`, mas não define `member_count` (retornando `null`).
6. **Integração com YouTube Data API e Cache:**
   - Em `app/Services/YoutubeService.php:83-143`: O método `getLatestVideos(int $maxResults = 5)` usa `Cache::remember('youtube_podpink_latest_videos_'.$maxResults, 43200, ...)` e possui tratamento gracioso com fallback em caso de credenciais não configuradas.
7. **Filament 4.0 Admin Resources:**
   - Em `app/Filament/Admin/Resources`: 5 resources totalmente funcionais (`Categories`, `Events`, `News`, `Projects`, `Users`).
8. **Arquivos Blade Órfãos:**
   - Na raiz de `resources/views/`, existem `news.blade.php` e `news-show.blade.php`, enquanto o `NewsController` renderiza `resources/views/news/index.blade.php` e `resources/views/news/show.blade.php`.

---

## 2. Logic Chain (Cadeia de Raciocínio Lógico)

1. **A partir da Observação 1 e 2**, nota-se que a camada de autenticação foi implementada com Laravel Breeze e Filament, mas a regra de autorização `canAccessPanel` em `User.php` não restringe o acesso por Role (`$this->roles()->where('name', 'Admin')->exists()`), expondo o painel `/admin` a qualquer usuário autenticado.
2. **A partir da Observação 1 (linha 32-35)**, as rotas `/profile` não estão dentro do middleware `auth`. Se um usuário não autenticado acessar `/profile`, `$request->user()` em `ProfileController.php:20` será `null`, causando erro fatal `Attempt to read property "name" on null` ao carregar a view `profile.edit`.
3. **A partir da Observação 3**, tags `<a>` aninhadas dentro de `<a>` no menu de navegação quebram o padrão da especificação HTML5 e criam inconsistência no comportamento do clique e no renderizador dos navegadores.
4. **A partir das Observações 4 e 5**, o módulo LTD está parcialmente funcional: ele renderiza dados do banco, mas possui elementos decorativos não funcionais (o filtro de status) e lógica de contagem de membros falha que não aproveita os relacionamentos reais existentes na tabela `project_user`.
5. **A partir das Observações 6 e 7**, as funcionalidades centrais de Notícias, Eventos, Educadores, PodPink e Gestão Administrativa via Filament estão bem estruturadas, com separação de responsabilidades adequada no backend e cache configurado.
6. **A partir da análise dos arquivos legados em `old/`**, o escopo original previa a página da **Atlética Chronos** (`atletica.html.twig`) e a página **Sobre os Desenvolvedores** (`sobre.html.twig`), que ainda não possuem rotas correspondentes no novo monolito Laravel.

---

## 3. Caveats (Ressalvas e Limitações)

- Não foram executados testes manuais com chaves ativas do YouTube Data API, porém a lógica de fallback do `YoutubeService` foi inspecionada e verificada estaticamente.
- O ambiente de testes utiliza Pest e SQLite em memória (`phpunit.xml`).

---

## 4. Conclusion (Conclusão)

O **NerdHub Web** possui uma base arquitetural sólida em Laravel 12, Filament 4, TailwindCSS e Alpine.js. O core de negócio para Notícias, Eventos, Educadores e PodPink está operacional e funcional.

Principais ações requeridas para os implementadores:
1. **Segurança Crítica:** Ajustar `canAccessPanel` no model `User` e adicionar o middleware `auth` no grupo de rotas `/profile` em `routes/web.php`.
2. **Correção de Frontend:** Corrigir a tag aninhada em `layouts/navigation.blade.php` e conectar a listagem real de membros em `ltd/show.blade.php`.
3. **Completude de Features:** Implementar o filtro dinâmico de projetos em `/ltd` e remover os arquivos Blade órfãos da raiz de `resources/views/`.
4. **Novas Páginas:** Desenvolver as páginas da Atlética e Sobre no padrão Blade/Tailwind atual.

O relatório completo e detalhado encontra-se documentado em:
`/home/bruno/Projetos/nerdhub-web/.agents/explorer_survey_2/analysis.md`.

---

## 5. Verification Method (Método de Verificação Independente)

Para reproduzir e verificar de forma autônoma os achados:

1. **Execução de Testes Automatizados:**
   ```bash
   php artisan test
   ```
2. **Inspeção de Código e Rotas:**
   - Verificar lista de rotas registradas:
     ```bash
     php artisan route:list
     ```
   - Verificar ausência de middleware `auth` na rota `profile.edit` via saída de `route:list`.
   - Inspecionar `app/Models/User.php:62-65` para verificar `canAccessPanel`.
   - Inspecionar `resources/views/layouts/navigation.blade.php:22-27` para constatar a tag `<x-nav-link>` aninhada.
3. **Validação do Painel Filament:**
   - Acessar `/admin` com um usuário não-admin criado via `UserFactory` e verificar que o acesso é permitido indevidamente antes da correção.
