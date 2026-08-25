# BRIEFING — 2026-08-25T17:26:30Z

## Mission
Mapear exaustivamente todas as páginas, rotas, telas, fluxos de usuário, estado, autenticação, modelos de dados, integrações de API/Backend e produzir um inventário detalhado de funcionalidades do NerdHub Web.

## 🔒 My Identity
- Archetype: explorer
- Roles: feature-mapper, state-analyzer, business-logic-surveyor
- Working directory: /home/bruno/Projetos/nerdhub-web/.agents/explorer_survey_2
- Original parent: ab4c1368-cfe4-48ef-a6d1-f50c4f421a81
- Milestone: codebase-survey-features-and-state

## 🔒 Key Constraints
- Read-only investigation — do NOT implement or modify source code
- Portuguese responses, Senior-to-Junior pedagogical tone
- Deliverables: analysis.md, handoff.md (5 components), progress.md

## Current Parent
- Conversation ID: ab4c1368-cfe4-48ef-a6d1-f50c4f421a81
- Updated: 2026-08-25T17:26:30Z

## Investigation State
- **Explored paths**:
  - `composer.json`, `package.json`, `tailwind.config.js`, `vite.config.js`
  - `routes/web.php`, `routes/auth.php`
  - `app/Http/Controllers/` (Home, News, Event, LTD/Project, Educator, Podpink, Profile)
  - `app/Models/` (User, News, Event, Project, Category, Role)
  - `app/Filament/` (Categories, Events, News, Projects, Users resources)
  - `app/Services/` (YoutubeService)
  - `database/migrations/`, `database/seeders/`, `database/factories/`
  - `resources/views/` (home, news, events, ltd, educators, podpink, profile, layouts, components)
  - `old/` (templates legados Twig: atletica, sobre, educadores, ltd, etc.)
  - `tests/` (Feature tests)
- **Key findings**:
  - Monolito Laravel 12 + Filament 4 + Breeze + Alpine.js + TailwindCSS.
  - 5 módulos de negócio públicos ativos: Home, Notícias (com categorias), Eventos (próximos e passados), LTD (Projetos do laboratório), Educadores (coordenação e corpo docente) e PodPink (integração YouTube).
  - Painel Admin Filament com 5 recursos CRUD completos.
  - Falha de autorização crítica: `canAccessPanel` no `User` retorna `true` para qualquer usuário logado.
  - Rota `/profile` exposta sem middleware `auth` em `routes/web.php`.
  - Placeholder visual sem lógica no filtro de projetos do LTD.
  - Funcionalidades legadas não migradas: Página da Atlética Chronos e Página Sobre/Desenvolvedores.
- **Unexplored areas**: Nenhuma pendência de survey.

## Key Decisions Made
- Estruturar o relatório `analysis.md` com explicações didáticas (dev sênior para júnior) cobrindo todo o fluxo da arquitetura, estado e catálogo de features.

## Artifact Index
- `/home/bruno/Projetos/nerdhub-web/.agents/explorer_survey_2/analysis.md` — Relatório Detalhado de Análise e Inventário de Funcionalidades
- `/home/bruno/Projetos/nerdhub-web/.agents/explorer_survey_2/handoff.md` — Relatório de Handoff com 5 seções
- `/home/bruno/Projetos/nerdhub-web/.agents/explorer_survey_2/progress.md` — Log de progresso e batimento cardíaco
