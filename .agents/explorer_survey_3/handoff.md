# Handoff Report — QA & Test Infrastructure Survey

**Agent:** Explorer 3 (QA & Test Infra Explorer)  
**Date:** 2026-08-25T17:27:00Z  
**Type:** Hard Handoff (Survey Phase Complete)  
**Artifacts Produced:**  
- `/home/bruno/Projetos/nerdhub-web/.agents/explorer_survey_3/analysis.md`  
- `/home/bruno/Projetos/nerdhub-web/.agents/explorer_survey_3/handoff.md`  
- `/home/bruno/Projetos/nerdhub-web/.agents/explorer_survey_3/progress.md`  
- `/home/bruno/Projetos/nerdhub-web/.agents/explorer_survey_3/BRIEFING.md`  

---

## 1. Observation

Durante a investigação detalhada do repositório `/home/bruno/Projetos/nerdhub-web`, constatamos diretamente:

1. **Stack de Testes & Configurações:**
   - Framework de testes backend: Pest PHP v4 (`"pestphp/pest": "^4.1"`, `"pestphp/pest-plugin-laravel": "^4.0"`) configurado em `composer.json` e `phpunit.xml`.
   - `phpunit.xml` define isolamento em memória SQLite:
     ```xml
     <env name="DB_CONNECTION" value="sqlite"/>
     <env name="DB_DATABASE" value=":memory:"/>
     <env name="CACHE_STORE" value="array"/>
     <env name="MAIL_MAILER" value="array"/>
     <env name="QUEUE_CONNECTION" value="sync"/>
     <env name="SESSION_DRIVER" value="array"/>
     ```
   - `tests/Pest.php` aplica `RefreshDatabase` globalmente para testes em `Feature/`.
   - `package.json` possui apenas `"build": "vite build"` e `"dev": "vite"`. Não há ferramentas E2E frontend (Playwright, Cypress) ou scripts de `lint` e `test`.
   - `composer.json` possui script de teste: `"test": ["@php artisan config:clear --ansi", "@php artisan test"]`.

2. **Inventário de Testes Existentes:**
   - Total de 8 arquivos de teste mapeados em `tests/`:
     - `tests/Unit/ExampleTest.php` (1 assertion placeholder)
     - `tests/Feature/ExampleTest.php` (1 teste GET `/`)
     - `tests/Feature/EducatorTest.php` (2 testes para `/educadores`)
     - `tests/Feature/ProfileTest.php` (5 testes para `/profile`)
     - `tests/Feature/Auth/AuthenticationTest.php` (4 testes de login/logout)
     - `tests/Feature/Auth/RegistrationTest.php` (2 testes de registro)
     - `tests/Feature/Auth/PasswordResetTest.php` (3 testes de redefinição de senha)
     - `tests/Feature/Auth/PasswordUpdateTest.php` (2 testes de alteração de senha)
     - `tests/Feature/Auth/PasswordConfirmationTest.php` (2 testes de confirmação)
     - `tests/Feature/Auth/EmailVerificationTest.php` (3 testes de verificação de email)

3. **Vulnerabilidade e Gaps de Rotas & Negócio:**
   - Em `routes/web.php` (linhas 32-35):
     ```php
     //todo adicionar midware de auth
     Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
     Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
     Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
     ```
     As rotas de `/profile` estão sem middleware de autenticação (`auth`), expondo `$request->user()->fill(...)` a falhas 500 para visitantes anônimos.
   - Nenhuma cobertura de testes para:
     - `NewsController` (`/news`, `/news/{slug}`, filtros por categoria)
     - `EventController` (`/events`, `/events/{slug}`)
     - `ProjectController` (`/ltd`, `/ltd/{project}`)
     - `PodpinkController` e `YoutubeService` (`/podpink`)
     - Painel administrativo Filament v4 (`app/Filament/Admin/Resources/*`)
   - Em `database/factories/NewsFactory.php` (linha 29): `"autor" => static::$user_id` onde `$user_id = 1` fixo, o que quebra criação em banco limpo se o usuário 1 não for previamente instanciado.
   - Ausência total de `EventFactory.php` e `CategoryFactory.php`.

---

## 2. Logic Chain

1. **Premissa 1:** A saúde de uma aplicação depende da cobertura de seus fluxos críticos de negócio e de proteções defensivas de rotas.
2. **Premissa 2:** Os 25 testes existentes no projeto cobrem exclusivamente o boilerplate de autenticação do Breeze e um teste básico de educadores; 100% dos módulos específicos de negócio (Notícias, Eventos, Projetos LTD, Podpink e Painel Admin Filament) estão descobertos.
3. **Premissa 3:** A rota `/profile` está exposta sem middleware `auth`, permitindo que requisições não autenticadas atinjam `ProfileController`, disparando exceção ao tentar invocar métodos em `$request->user()`.
4. **Premissa 4:** A criação de testes automatizados adicionais requer `EventFactory`, `CategoryFactory` e a correção do `NewsFactory` para garantir independência e idiopatia dos testes.
5. **Conclusão Lógica:** A infraestrutura de testes backend (Pest v4 + SQLite em memória) é excelente e veloz, mas necessita imediatamente de:
   - Blindagem da rota `/profile`.
   - Criação/correção das Factories.
   - Implementação da Suíte E2E Opaque-Box estruturada em 4 Tiers para cobrir todos os fluxos públicos e administrativos.

---

## 3. Caveats

- **Execução Dinâmica de Testes no Terminal:** A execução de comandos interativos no terminal dependia de confirmação de permissões no ambiente; a análise foi conduzida via auditoria estática profunda e verificação cruzada de todos os arquivos de configuração, código-fonte, rotas, modelos, controllers e migrations.
- **Ambiente de Produção / Docker:** Supõe-se que em produção as variáveis de ambiente (`YOUTUBE_API_KEY`, banco de dados) serão fornecidas via `.env` do Dokploy/Docker.

---

## 4. Conclusion

A infraestrutura de testes do NerdHub Web possui fundação sólida no backend com Pest PHP v4 e isolamento adequado de banco de dados (`:memory:`), porém apresenta gaps críticos de cobertura de negócio e uma vulnerabilidade na rota `/profile`. 

A arquitetura recomendada para a **Suíte de Testes E2E Opaque-Box** foi dividida em 4 Tiers:
- **Tier 1 (Smoke & Baseline Sanity):** Verificação HTTP 200 de todas as rotas públicas.
- **Tier 2 (Core User Journeys):** Jornadas completas de leitura, filtros de notícias, inscrição em eventos, navegação de projetos LTD e autenticação/perfil.
- **Tier 3 (Edge Cases & Defensive Boundaries):** Proteção contra acessos anônimos, 404 em slugs inexistentes, validação de inputs e mocks defensivos (`YoutubeService` com `Http::fake()`).
- **Tier 4 (Admin Lifecycle & Mutation Integrity):** Ciclo completo de criação/edição/deleção no Filament com reflexo imediato no frontend público.

---

## 5. Verification Method

Para verificar independentemente todos os achados deste relatório:

1. **Inspecionar arquivos de configuração e rotas:**
   - `routes/web.php` (linhas 32-36) -> verificar ausência de middleware `auth` em `/profile`.
   - `database/factories/NewsFactory.php` -> verificar hardcoded `$user_id = 1`.
   - `database/factories/` -> verificar ausência de `EventFactory.php` e `CategoryFactory.php`.
   - `package.json` -> verificar ausência de scripts de teste e linting.
   - `app/Services/YoutubeService.php` -> verificar chamadas a `Http::get` sem mock.
2. **Executar a suíte de testes do projeto:**
   - `php artisan test` ou `composer test` -> roda a suíte atual de 25 testes do Breeze/Pest.
   - `./vendor/bin/pint --test` -> valida conformidade de estilo e sintaxe do código PHP.
