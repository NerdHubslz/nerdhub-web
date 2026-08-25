# Project: NerdHub Web

## Architecture
- **Framework & Backend:** Laravel 12 (PHP 8.2+), MVC architecture, Service Layer (`YoutubeService`), Eloquent ORM.
- **Admin Panel:** Filament v4 modular resources (`app/Filament/Admin/Resources/`).
- **Frontend & Styling:** Server-rendered Blade components, Tailwind CSS v3/v4 via Vite 7, Alpine.js for lightweight UI reactivity.
- **Database & Testing:** SQLite / MySQL, Database Migrations, Seeders, Factories, Pest PHP v4 (`:memory:` isolated test execution).
- **External Integrations:** YouTube Data API v3 for PodPink com 12-hour caching and graceful fallback.

---

## Feature Inventory
| # | Feature | Description | Milestone | Source | Status |
|---|---------|-------------|-----------|--------|--------|
| 1 | Auth & Profile Security | Blindagem da rota `/profile` com middleware `auth` e autorização estrita de acesso ao Filament via `canAccessPanel` | M1 | Survey | DONE |
| 2 | Model Factories | Criação e ajuste de Factories (`NewsFactory`, `EventFactory`, `CategoryFactory`) para idiopatia de testes | M1 | Survey | DONE |
| 3 | Navigation Markup Fix | Correção do aninhamento inválido de `<x-nav-link>` em `navigation.blade.php` | M1 | Survey | DONE |
| 4 | News Module | Listagem de notícias com paginação, filtro por categorias e página de leitura com slug | M2 | Survey | IN_PROGRESS |
| 5 | Events Module | Listagem de eventos/hackathons da comunidade e página de detalhes | M2 | Survey | IN_PROGRESS |
| 6 | LTD Projects Module | Listagem com filtro dinâmico de status (todos, em andamento, concluídos) e página de detalhe com exibição real de membros | M2 | Survey | IN_PROGRESS |
| 7 | Educators Module | Listagem de professores, mentores e educadores com links sociais | M2 | Survey | IN_PROGRESS |
| 8 | PodPink (YouTube) Module | Vitrine de episódios do podcast PodPink integrando com YouTube Data API e cache de 12h | M2 | Survey | IN_PROGRESS |
| 9 | Atlética Chronos Page | Página institucional da Atlética Chronos (portada da base legada em `old/`) | M2 | Survey | IN_PROGRESS |
| 10 | Sobre Nós (About) Page | Página sobre a comunidade NerdHub e seus desenvolvedores | M2 | Survey | IN_PROGRESS |
| 11 | Filament Admin Resources | Gestão CRUD completa de Categorias, Notícias, Eventos, Projetos e Usuários com controle de permissões | M3 | Survey | PLANNED |
| 12 | E2E Test Suite (Tiers 1-4) | Suíte completa de testes E2E Opaque-Box com Pest (Sanity, User Journeys, Edge Cases e Admin Lifecycle) | M4 | Survey | PLANNED |
| 13 | Adversarial Coverage Hardening | Testes de estresse, segurança, limites e validação adversarial de cobertura | M5 | Project Pattern | PLANNED |

---

## Milestones
| # | Name | Scope | Dependencies | Status |
|---|------|-------|-------------|--------|
| M1 | Security, Factories & Core Robustness | Blindagem de rotas `/profile`, `canAccessPanel` com verificação de Role Admin, correção do menu Blade e criação das Factories (`CategoryFactory`, `EventFactory`, ajuste do `NewsFactory`) | none | DONE |
| M2 | Public Modules & Feature Parity | Filtro funcional de projetos em `/ltd`, correção de contagem de membros em `ltd.show`, criação das páginas `/atletica` e `/sobre`, `$fillable` no modelo `Role`, e limpeza de views órfãs | M1 | IN_PROGRESS |
| M3 | Admin Panel & Integration Hardening | Validação e ajustes finos nos Resources do Filament 4, mocks defensivos para `YoutubeService` e testes de autorização admin | M1, M2 | PLANNED |
| M4 | E2E Testing Track (Tiers 1 to 4) | Implementação da suíte completa de testes E2E com Pest cobrindo 100% do inventário de features e publicação do `TEST_READY.md` | M1, M2, M3 | PLANNED |
| M5 | Adversarial Hardening (Tier 5) & Victory Readiness | Auditoria de integridade, testes de estresse com Challengers, validação de 100% de aprovação e preparação para Victory Audit do Sentinel | M4 | PLANNED |

---

## Interface Contracts

### Security & Auth Contract (`app/Models/User.php`) [VERIFIED & PASSING]
- `public function canAccessPanel(Panel $panel): bool`: Retorna `$this->isAdmin()`.
- `public function hasRole(string $roleName): bool`: Verifica se a role existe no relacionamento `roles()`.
- Rotas `/profile` (`profile.edit`, `profile.update`, `profile.destroy`): Envelopadas em `middleware(['auth'])`.

### LTD Projects Filter Contract (`app/Http/Controllers/ProjectController.php`)
- Rota: `GET /ltd?status={all|in-progress|completed}`
- Parâmetro `status`:
  - `null` ou `all`: Retorna todos os projetos (`Project::query()`).
  - `in-progress`: Filtra `status = 'Em andamento'` ou slug correspondente.
  - `completed`: Filtra `status = 'Concluído'` ou slug correspondente.

### Project Member Relation (`app/Models/Project.php` & `resources/views/ltd/show.blade.php`)
- Relação: `$project->users()` (BelongsToMany).
- Contagem e Exibição: Usar `$project->users` para renderizar avatares reais dos membros associados ou `$project->users->count()`.

### Atlética & Sobre Routes
- `GET /atletica` -> `name('atletica')` -> `AtleticaController::class, 'index'` -> `resources/views/atletica.blade.php`
- `GET /sobre` -> `name('about')` -> `AboutController::class, 'index'` -> `resources/views/about.blade.php`
- Links incorporados na barra de navegação e rodapé.

### Role Model Robustness (`app/Models/Role.php`)
- Adicionar `protected $fillable = ['name', 'description'];` para prevenir exceções de Mass Assignment em invocações diretas de Eloquent.

---

## Code Layout
```
nerdhub-web/
├── app/
│   ├── Filament/Admin/Resources/
│   │   ├── Categories/
│   │   ├── Events/
│   │   ├── News/
│   │   ├── Projects/
│   │   └── Users/
│   ├── Http/Controllers/
│   │   ├── AboutController.php
│   │   ├── AtleticaController.php
│   │   ├── EducatorController.php
│   │   ├── EventController.php
│   │   ├── HomeController.php
│   │   ├── NewsController.php
│   │   ├── PodpinkController.php
│   │   ├── ProfileController.php
│   │   └── ProjectController.php
│   ├── Models/
│   │   ├── Category.php
│   │   ├── Event.php
│   │   ├── News.php
│   │   ├── Project.php
│   │   ├── Role.php
│   │   └── User.php
│   └── Services/
│       └── YoutubeService.php
├── database/
│   ├── factories/
│   │   ├── CategoryFactory.php
│   │   ├── EventFactory.php
│   │   ├── NewsFactory.php
│   │   ├── ProjectFactory.php
│   │   ├── RoleFactory.php
│   │   └── UserFactory.php
│   └── seeders/
├── resources/
│   └── views/
│       ├── layouts/
│       │   ├── app.blade.php
│       │   └── navigation.blade.php
│       ├── news/
│       ├── events/
│       ├── ltd/
│       ├── educators/
│       ├── atletica.blade.php
│       ├── about.blade.php
│       └── home.blade.php
├── routes/
│   ├── auth.php
│   └── web.php
└── tests/
    ├── Feature/
    │   ├── Auth/
    │   ├── SecurityTest.php
    │   ├── NavigationTest.php
    │   ├── AdversarialM1Test.php
    │   ├── NewsTest.php
    │   ├── EventTest.php
    │   ├── ProjectTest.php
    │   ├── EducatorTest.php
    │   ├── PodpinkTest.php
    │   ├── InstitutionalPagesTest.php
    │   └── FilamentAdminTest.php
    └── Unit/
        └── DatabaseFactoriesTest.php
```
