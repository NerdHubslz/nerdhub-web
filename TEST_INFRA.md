# E2E Test Infra: NerdHub Web

## Test Philosophy
- **Opaque-box & Requirement-driven:** Derivada dos fluxos de usuário e contratos de rotas/regras de negócio do portal, sem dependência de detalhes privados de implementação.
- **Framework de Testes:** Pest PHP v4 (`pestphp/pest`) com isolamento em memória SQLite (`:memory:`) e `RefreshDatabase`.
- **Metodologia:** Category-Partition + Boundary Value Analysis + Pairwise Combinatorial Testing + Real-World Workload Testing (Tiers 1 a 4).

---

## Feature Inventory & Test Mapping
| # | Feature | Source (Requirement) | Tier 1 (Smoke/Sanity) | Tier 2 (Core Journeys) | Tier 3 (Edge & Boundaries) | Tier 4 (Admin Lifecycle) |
|---|---------|----------------------|:---------------------:|:----------------------:|:--------------------------:|:------------------------:|
| 1 | Auth & Profile Security | Security Audit | 5 | 5 | ✓ | ✓ |
| 2 | Home & General Navigation | Public Portal | 5 | 5 | ✓ | - |
| 3 | News & Categories Module | Portal Content | 5 | 5 | ✓ | ✓ |
| 4 | Events & Community Module | Portal Content | 5 | 5 | ✓ | ✓ |
| 5 | LTD Projects & Filtering | Showcase & OpenSource| 5 | 5 | ✓ | ✓ |
| 6 | Educators & Mentors Module | Education Hub | 5 | 5 | ✓ | - |
| 7 | PodPink (YouTube Integration)| Multimedia & Cache | 5 | 5 | ✓ | - |
| 8 | Atlética Chronos & Sobre Pages | Institutional | 5 | 5 | ✓ | - |
| 9 | Filament Admin Panel CRUD | Administration | 5 | 5 | ✓ | ✓ |

---

## Test Architecture
- **Runner:** Pest PHP v4 via `php artisan test` ou `./vendor/bin/pest`.
- **Location:** `tests/Feature/` e `tests/Feature/E2E/`.
- **Isolamento de Dados:** `use RefreshDatabase;` e factories idiopáticas para cada modelo (`UserFactory`, `CategoryFactory`, `NewsFactory`, `EventFactory`).
- **Mocks Defensivos:** `Http::fake()` para chamadas da API do YouTube em `YoutubeService`.

---

## Real-World Application Scenarios (Tier 4)
| # | Scenario | Features Exercised | Complexity |
|---|----------|--------------------|------------|
| 1 | Criação de Notícia no Admin e visualização imediata com filtro por Categoria no Portal Público | F1, F3, F9 | Médio |
| 2 | Criação de Evento no Admin e verificação de detalhes e links no Frontend | F1, F4, F9 | Médio |
| 3 | Cadastro de Projeto LTD com múltiplos membros e validação na vitrine pública com filtros de status | F1, F5, F9 | Médio |
| 4 | Fluxo de Segurança: Tentativa de acesso anônimo a `/profile` e tentativa de acesso não-admin a `/admin` | F1, F9 | Alto |
| 5 | Consumo resiliente do PodPink: fallback gracioso sem credenciais e consumo com mock de API | F7 | Médio |

---

## Coverage Thresholds
- **Tier 1 (Feature Coverage):** ≥ 5 casos de teste de sanidade por rota/recurso (Status 200/Redirects).
- **Tier 2 (Boundary & User Journeys):** ≥ 5 casos de jornada de usuário com filtros, paginação e visualização de conteúdo.
- **Tier 3 (Cross-Feature & Defesa):** Testes de permissão, 404 para entidades inexistentes, validação de inputs e integridade de sessões.
- **Tier 4 (Real-World Application Scenarios):** Ciclos completos de mutação via Filament e reflexão no frontend público.
- **Total Mínimo:** 50+ testes de alta fidelidade cobrindo 100% das áreas do sistema.
