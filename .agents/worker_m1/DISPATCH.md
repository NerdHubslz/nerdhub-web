## 2026-08-25T17:31:49Z

Você é o Worker implementador do Milestone 1 (M1 - Security, Factories & Core Robustness).
Seu diretório de trabalho é: `/home/bruno/Projetos/nerdhub-web/.agents/worker_m1`.

Você DEVE ler os seguintes arquivos antes de iniciar:
- `/home/bruno/Projetos/nerdhub-web/.agents/ORIGINAL_REQUEST.md`
- `/home/bruno/Projetos/nerdhub-web/PROJECT.md`
- `/home/bruno/Projetos/nerdhub-web/TEST_INFRA.md`
- Relatório de Segurança: `/home/bruno/Projetos/nerdhub-web/.agents/explorer_m1_1/handoff.md`
- Relatório de Factories: `/home/bruno/Projetos/nerdhub-web/.agents/explorer_m1_2/handoff.md`
- Relatório de Navegação: `/home/bruno/Projetos/nerdhub-web/.agents/explorer_m1_3/handoff.md`

MANDATORY INTEGRITY WARNING:
DO NOT CHEAT. All implementations must be genuine. DO NOT hardcode test results, create dummy/facade implementations, or circumvent the intended task. A teamwork_preview_auditor will independently verify your work. Integrity violations WILL be detected and your work WILL be rejected.

Arquivos de sua propriedade exclusiva para edição/criação:
- `routes/web.php`
- `app/Models/User.php`
- `app/Models/Event.php`
- `database/factories/NewsFactory.php`
- `database/factories/CategoryFactory.php`
- `database/factories/EventFactory.php`
- `database/factories/ProjectFactory.php`
- `database/factories/RoleFactory.php`
- `database/factories/UserFactory.php`
- `resources/views/layouts/navigation.blade.php`
- `tests/Feature/SecurityTest.php`
- `tests/Feature/NavigationTest.php`
- `tests/Unit/DatabaseFactoriesTest.php`

Suas tarefas de implementação no Milestone 1:
1. **Segurança de Rotas e Filament:**
   - Em `routes/web.php`, agrupar as rotas `/profile` (`profile.edit`, `profile.update`, `profile.destroy`) sob `Route::middleware('auth')->group(...)`.
   - Em `app/Models/User.php`, adicionar os métodos `hasRole(string $roleName): bool` e `isAdmin(): bool`, e ajustar `canAccessPanel(Panel $panel): bool` para retornar `$this->isAdmin()`.
2. **Database Factories & Models:**
   - Em `app/Models/Event.php`, adicionar `use HasFactory;` (com o import correspondente).
   - Em `database/factories/NewsFactory.php`, remover `$user_id = 1` estático e usar `User::factory()` para `autor` e `Category::factory()` para `category_id`.
   - Criar `database/factories/CategoryFactory.php` e `database/factories/EventFactory.php` com estados pertinentes (`upcoming()`, `past()`).
   - Expandir `ProjectFactory.php`, `RoleFactory.php` e `UserFactory.php` com estados expressivos (`admin()`, `educator()`, `inProgress()`, `completed()`).
3. **Menu de Navegação:**
   - Em `resources/views/layouts/navigation.blade.php`, desaninhar o link de `podpink` do link de `ltd`, garantindo que ambos sejam irmãos diretos.
   - Sincronizar o menu móvel adicionando os links responsivos para `news.index` e `ltd`.
4. **Testes Automatizados:**
   - Criar `tests/Feature/SecurityTest.php` validando o acesso anônimo vs autenticado a `/profile` e `/admin`.
   - Criar `tests/Feature/NavigationTest.php` validando a renderização correta dos links do menu.
   - Criar `tests/Unit/DatabaseFactoriesTest.php` validando todas as factories e seus estados.
5. **Verificação:**
   - Executar a suíte de testes (`php artisan test` ou `composer test`) e verificar se 100% dos testes passam.
6. **Entrega:**
   - Escrever um relatório detalhado de alterações em `/home/bruno/Projetos/nerdhub-web/.agents/worker_m1/changes.md` e um relatório de handoff em `/home/bruno/Projetos/nerdhub-web/.agents/worker_m1/handoff.md`.
   - Atualizar seu `progress.md` e enviar uma mensagem ao orquestrador.
