# Relatório de Estratégia de QA e Cobertura de Testes — Módulos Públicos (M2)

> **Autor:** Explorer 3 (M2 — Public Modules QA & Test Strategy)  
> **Data:** 25 de Agosto de 2026  
> **Status:** Concluído com Sucesso  
> **Público-Alvo:** Engenharia de Software / Desenvolvedores NerdHub Web  

---

## 1. Visão Geral e Filosofia de Testes

Fala, dev! Como um sênior mentorando você nessa jornada, quero reforçar um princípio fundamental: **testes automatizados não são burocracia, são a rede de proteção que permite que nosso código evolua rápido e sem medo de quebrar em produção**.

No ecossistema do **NerdHub Web** (Laravel 12 + Pest PHP v4 + Blade/Tailwind), os módulos públicos são a vitrine da nossa comunidade acadêmica. Um usuário anônimo ou estudante deve conseguir navegar por notícias, eventos, projetos, educadores, podcasts e páginas institucionais com máxima fluidez e confiabilidade.

Nossa estratégia adota a metodologia de **Testes Opaque-Box Orientados a Contratos e Comportamento**:
1. **Tier 1 (Smoke / Sanity):** Garantir que todas as rotas públicas respondem HTTP 200 e renderizam os layouts corretos.
2. **Tier 2 (Core User Journeys):** Testar fluxos reais do usuário (filtros de notícias e projetos, paginação, visualização por slug, listagem de eventos passados e futuros).
3. **Tier 3 (Edge Cases & Defesa):** Slugs inexistentes (404), filtros por categorias vazias, falhas e ausência de chaves de APIs externas (YouTube Data API v3), e isolamento de permissões/roles.

---

## 2. Diagnóstico da Infraestrutura Atual de Testes

Durante a investigação profunda do ambiente de execução (`./vendor/bin/pest`), identificamos 3 pontos críticos de infraestrutura que afetam os testes e que devem ser sanados no Milestone 2:

### 2.1. Falta de `APP_KEY` no `phpunit.xml`
- **Sintoma:** Ao executar testes via Pest sem `.env` local, o Laravel dispara `MissingAppKeyException: No application encryption key has been specified.`
- **Causa:** O arquivo `phpunit.xml` não possui a variável `<env name="APP_KEY" .../>` no bloco `<php>`.
- **Solução Recomendada:** Adicionar uma chave de teste fixa no `phpunit.xml`:
  ```xml
  <env name="APP_KEY" value="base64:6kYv01JgV8b1F+o0nFvjJg+JmZ2U1h2qK7mJ9tYqQvU="/>
  ```

### 2.2. Resolução de Assets do Vite em Testes de Views Blade
- **Sintoma:** Ao testar rotas que utilizam `app.blade.php` contendo `@vite(...)`, o teste falha com `Vite manifest not found at ... public/build/manifest.json`.
- **Causa:** O ambiente de testes em memória não requer compilação de assets frontend.
- **Solução Recomendada:** Configurar `$this->withoutVite()` globalmente no `tests/Pest.php` para a suíte `Feature`:
  ```php
  pest()->extend(Tests\TestCase::class)
      ->use(Illuminate\Foundation\Testing\RefreshDatabase::class)
      ->beforeEach(function () {
          $this->withoutVite();
      })
      ->in('Feature');
  ```

### 2.3. MassAssignmentException no Model `Role`
- **Sintoma:** Chamadas a `Role::create(['name' => 'Educador'])` ou `Role::firstOrCreate(...)` disparam `MassAssignmentException`.
- **Causa:** O modelo `app/Models/Role.php` não declara `protected $fillable = ['name', 'description'];`.
- **Solução Recomendada:** Adicionar `$fillable` no Model `Role`.

---

## 3. Mapeamento e Estratégia por Módulo Público

Abaixo está o detalhamento completo dos 6 módulos públicos, seus contratos de rota, controladores, modelos e cenários de testes projetados.

```
                  ┌────────────────────────────────────────────────────────┐
                  │                 NerdHub Web Portal                     │
                  └──────────────────────────┬─────────────────────────────┘
                                             │
      ┌──────────────┬──────────────┬────────┴─────┬──────────────┬──────────────┐
      │              │              │              │              │              │
      ▼              ▼              ▼              ▼              ▼              ▼
 ┌─────────┐   ┌──────────┐   ┌───────────┐  ┌───────────┐  ┌───────────┐  ┌───────────────┐
 │ Notícias│   │ Eventos  │   │Educadores │  │  PodPink  │  │ProjetosLTD│  │Institucional  │
 │(News)   │   │(Events)  │   │(Educators)│  │ (YouTube) │  │ (Projects)│  │(Atlética/Sobre│
 └─────────┘   └──────────┘   └───────────┘  └───────────┘  └───────────┘  └───────────────┘
```

---

### 3.1. Módulo de Notícias (`NewsController`)

#### Arquitetura e Rotas
- **Rotas:**
  - `GET /news` (`news.index`) -> `NewsController@index`
  - `GET /news/{news:slug}` (`news.show`) -> `NewsController@show`
- **Modelos:** `News` (com `Category` e autor `User`), `Category`.
- **Comportamento:**
  - Suporta filtro por query string `?category={slug}`.
  - Pagina em blocos de 10 notícias.
  - Carrega categorias com contagem de notícias (`Category::withCount('news')`).
  - Renderiza o conteúdo formatado em HTML e gera resumo (`excerpt`) automático de até 150 caracteres.

#### Suíte de Testes: `tests/Feature/NewsTest.php`

| # | Cenário de Teste | Tipo | Objetivo / Ação | Asserções Esperadas |
|---|------------------|------|-----------------|---------------------|
| 1 | `guest_can_view_news_index_page` | Smoke / Tier 1 | `GET /news` | Status 200, visualiza header de notícias e sidebar de categorias. |
| 2 | `news_index_lists_published_news_with_pagination` | Core / Tier 2 | Criar 15 notícias via `NewsFactory`. Acessar `/news` e `/news?page=2`. | Na página 1: vê as 10 mais recentes. Na página 2: vê as 5 restantes e link de página anterior. |
| 3 | `news_can_be_filtered_by_category_slug` | Core / Tier 2 | Criar 2 categorias ('Tech' e 'Gamer') e notícias vinculadas. Acessar `/news?category=tech`. | Exibe apenas as notícias de 'Tech'; não exibe as notícias de 'Gamer'. |
| 4 | `news_filtering_with_empty_or_unknown_category_displays_empty_state` | Edge / Tier 3 | Acessar `/news?category=categoria-inexistente`. | Status 200, exibe "Nenhuma notícia encontrada nesta categoria." e link "Voltar para todas as notícias". |
| 5 | `guest_can_view_single_news_by_slug` | Core / Tier 2 | Criar notícia com slug `novidades-do-nerdhub`. Acessar `/news/novidades-do-nerdhub`. | Status 200, exibe título, autor, data formatada (`d/m/Y H:i`) e HTML do conteúdo. |
| 6 | `guest_receives_404_when_accessing_non_existent_news_slug` | Edge / Tier 3 | Acessar `/news/slug-totalmente-invalido-404`. | Status 404 Not Found. |
| 7 | `news_sidebar_displays_categories_with_accurate_counts` | Core / Tier 2 | Criar categorias com 3 e 5 notícias. Acessar `/news`. | Vê o nome das categorias e as contagens correspondentes `[3]` e `[5]`. |
| 8 | `news_model_excerpt_accessor_limits_text_to_150_chars` | Unit/Feature | Criar notícia com texto de 300 caracteres com tags HTML `<p>`. | O atributo `$news->excerpt` remove tags HTML e limita a 150 caracteres. |

---

### 3.2. Módulo de Eventos (`EventController`)

#### Arquitetura e Rotas
- **Rotas:**
  - `GET /events` (`events.index`) -> `EventController@index`
  - `GET /events/{event:slug}` (`events.show`) -> `EventController@show`
- **Modelos:** `Event` (casts para `start_time` e `end_time` como `datetime`).
- **Comportamento:**
  - Divide a listagem em duas coleções:
    - `$upcomingEvents`: `where('start_time', '>=', now())->orderBy('start_time')` (ordem crescente).
    - `$pastEvents`: `where('start_time', '<', now())->orderBy('start_time', 'desc')` (ordem decrescente).
  - Exibe na página de detalhes o local, link de inscrição externo, horários e banner.

#### Suíte de Testes: `tests/Feature/EventTest.php`

| # | Cenário de Teste | Tipo | Objetivo / Ação | Asserções Esperadas |
|---|------------------|------|-----------------|---------------------|
| 1 | `guest_can_view_events_index_page` | Smoke / Tier 1 | `GET /events` | Status 200, visualiza seções de eventos futuros e eventos passados. |
| 2 | `events_index_properly_segregates_upcoming_and_past_events` | Core / Tier 2 | Criar 3 eventos futuros (`upcoming()`) e 2 passados (`past()`). `GET /events`. | Ambos os grupos são renderizados nas respectivas seções da view. |
| 3 | `upcoming_events_are_ordered_chronologically_ascending` | Boundary / Tier 3 | Criar eventos para daqui a 10 dias, 2 dias e 5 dias. | O evento de 2 dias aparece antes do de 5 dias e do de 10 dias. |
| 4 | `past_events_are_ordered_chronologically_descending` | Boundary / Tier 3 | Criar eventos passados de 10 dias atrás, 2 dias atrás e 5 dias atrás. | O evento de 2 dias atrás aparece antes do de 5 dias atrás e do de 10 dias atrás. |
| 5 | `guest_can_view_event_details_by_slug` | Core / Tier 2 | Criar evento com slug `hackathon-estacio-2026`. `GET /events/hackathon-estacio-2026`. | Status 200, exibe título, descrição, local e link de inscrição. |
| 6 | `guest_receives_404_when_accessing_non_existent_event_slug` | Edge / Tier 3 | `GET /events/evento-fantasma-404`. | Status 404 Not Found. |
| 7 | `events_index_renders_cleanly_when_no_events_exist` | Edge / Tier 3 | Banco sem eventos. `GET /events`. | Status 200, exibe mensagens de estado vazio sem disparar erros PHP. |

---

### 3.3. Módulo de Educadores (`EducatorController`)

#### Arquitetura e Rotas
- **Rota:** `GET /educadores` (`educators.index`) -> `EducatorController@index`
- **Modelos:** `User`, `Role` (relação `roles()` BelongsToMany).
- **Comportamento:**
  - Filtra apenas usuários que possuem a Role com `name = 'Educador'`.
  - Isola o Coordenador: busca o primeiro educador com `position LIKE '%Coordenad%'`.
  - Os demais educadores são paginados em blocos de 10, excluindo o ID do coordenador para evitar duplicação em tela.

#### Suíte de Testes: `tests/Feature/EducatorTest.php`

| # | Cenário de Teste | Tipo | Objetivo / Ação | Asserções Esperadas |
|---|------------------|------|-----------------|---------------------|
| 1 | `guest_can_view_educators_page` | Smoke / Tier 1 | `GET /educadores` | Status 200. |
| 2 | `educators_page_shows_only_users_with_educator_role` | Defense / Tier 3 | Criar 1 Educador, 1 Admin e 1 Aluno (sem role de educador). `GET /educadores`. | Vê o nome do Educador. Não vê os nomes do Aluno nem do Admin. |
| 3 | `coordinator_is_identified_by_position_and_highlighted` | Core / Tier 2 | Criar educador com `position = 'Coordenador do Curso'`. `GET /educadores`. | Exibido na seção principal de destaque da coordenação. |
| 4 | `coordinator_is_excluded_from_general_educators_list` | Core / Tier 2 | Criar 1 Coordenador e 3 Professores. | O Coordenador aparece no bloco de coordenação e não duplica na grade geral. |
| 5 | `educators_pagination_functions_correctly_with_over_10_educators` | Core / Tier 2 | Criar 15 educadores. `GET /educadores?page=2`. | Paginação de 10 itens por página funciona perfeitamente. |
| 6 | `educator_cards_display_position_and_bio` | Core / Tier 2 | Criar educador com bio e cargo específicos. | Status 200, assertSee de cargo e bio no DOM. |

---

### 3.4. Módulo PodPink (`PodpinkController` & `YoutubeService`)

#### Arquitetura e Rotas
- **Rota:** `GET /podpink` (`podpink`) -> `PodpinkController@index`
- **Serviço:** `App\Services\YoutubeService`
- **Comportamento:**
  - O controller injeta `YoutubeService` e invoca `getLatestVideos(4)`.
  - `YoutubeService` consulta a API do YouTube v3 em 2 etapas:
    1. `channels` (para recuperar o `playlistId` dos uploads do canal).
    2. `playlistItems` (para listar os 4 vídeos mais recentes).
  - Cache de 12 horas (43.200 segundos) em `Cache::remember`.
  - Fallback gracioso: se chaves não estiverem configuradas ou se a API falhar, captura a exceção, loga warning/error e retorna `[]`, renderizando o aviso "Nenhum vídeo encontrado no momento." sem quebrar a view.

#### Suíte de Testes: `tests/Feature/PodpinkTest.php`

| # | Cenário de Teste | Tipo | Objetivo / Ação | Asserções Esperadas |
|---|------------------|------|-----------------|---------------------|
| 1 | `podpink_page_renders_successfully_with_mocked_youtube_api` | Core / Tier 2 | Mockar com `Http::fake()` as chamadas da API do YouTube retornando 4 vídeos. `GET /podpink`. | Status 200, visualiza os títulos dos 4 vídeos e links `youtube.com/watch?v=...`. |
| 2 | `podpink_page_renders_gracefully_when_credentials_are_missing` | Edge / Tier 3 | Configurar `services.youtube.key = null` e `services.youtube.channel_id = null`. `GET /podpink`. | Status 200, não estoura erro, exibe "Nenhum vídeo encontrado no momento." |
| 3 | `podpink_page_handles_youtube_api_500_or_network_error_gracefully` | Edge / Tier 3 | Mockar `Http::fake(['https://www.googleapis.com/youtube/v3/*' => Http::response(null, 500)])`. `GET /podpink`. | Status 200, fallback ativado sem crash. |
| 4 | `podpink_youtube_service_caches_api_responses_for_12_hours` | Defesa / Tier 3 | Executar 2 requisições consecutivas a `/podpink` com cache ativado. | `Http::assertSentCount(2)` (apenas 1 chamada para channels e 1 para playlistItems na primeira vez; a segunda usa cache). |
| 5 | `podpink_page_displays_hosts_information` | Smoke / Tier 1 | `GET /podpink`. | Visualiza os cards das apresentadoras Jhenefer Amorim (Host) e Alynne Porto (Co-host) com links sociais. |
| 6 | `podpink_page_displays_youtube_subscribe_cta_section` | Smoke / Tier 1 | `GET /podpink`. | Visualiza a seção "Inscreva-se no nosso Canal!" e link externo para `@PodPink`. |

---

### 3.5. Módulo de Projetos LTD (`ProjectController`)

#### Arquitetura e Rotas
- **Rotas:**
  - `GET /ltd` (`ltd`) -> `ProjectController@index`
  - `GET /ltd/{project}` (`ltd.show`) -> `ProjectController@show`
- **Modelos:** `Project`, `User` (relação `users()` BelongsToMany via tabela pivô `project_user`).
- **Contrato de Filtro:**
  - `GET /ltd?status=all` ou sem parâmetro: retorna todos os projetos.
  - `GET /ltd?status=in-progress`: filtra projetos com `status = 'Em andamento'`.
  - `GET /ltd?status=completed`: filtra projetos com `status = 'Concluído'`.
- **Contrato de Detalhe:**
  - Exibe o progresso percentual, cliente, galeria de imagens, documentos e contagem real de membros associados através de `$project->users`.

#### Suíte de Testes: `tests/Feature/ProjectTest.php`

| # | Cenário de Teste | Tipo | Objetivo / Ação | Asserções Esperadas |
|---|------------------|------|-----------------|---------------------|
| 1 | `guest_can_view_ltd_projects_index_page` | Smoke / Tier 1 | `GET /ltd`. | Status 200, visualiza header do LTD e seção de projetos. |
| 2 | `projects_can_be_filtered_by_status_in_progress` | Core / Tier 2 | Criar 2 projetos em andamento (`inProgress()`) e 2 concluídos (`completed()`). `GET /ltd?status=in-progress`. | Vê os projetos em andamento; não vê os concluídos. |
| 3 | `projects_can_be_filtered_by_status_completed` | Core / Tier 2 | `GET /ltd?status=completed`. | Vê os projetos concluídos; não vê os em andamento. |
| 4 | `projects_filter_all_or_empty_returns_all_projects` | Core / Tier 2 | `GET /ltd?status=all` e `GET /ltd`. | Vê todos os 4 projetos cadastrados. |
| 5 | `guest_can_view_single_project_details` | Core / Tier 2 | Criar projeto com tecnologias, cliente e descrição. `GET /ltd/{project->id}`. | Status 200, visualiza detalhes completos do projeto. |
| 6 | `guest_receives_404_when_accessing_non_existent_project` | Edge / Tier 3 | `GET /ltd/999999`. | Status 404 Not Found. |
| 7 | `project_show_page_displays_actual_team_members_and_count` | Core / Tier 2 | Criar projeto e associar 3 usuários via `$project->users()->attach(...)`. `GET /ltd/{project->id}`. | Visualiza "3 Participantes" no DOM e avatares dos membros associados. |
| 8 | `projects_index_displays_empty_state_when_no_projects_match_filter` | Edge / Tier 3 | `GET /ltd?status=completed` (sem projetos concluídos existentes). | Exibe mensagem "Nenhum projeto encontrado." sem quebrar layout. |

---

### 3.6. Páginas Institucionais (`AtleticaController` & `AboutController`)

#### Arquitetura e Rotas
- **Rotas:**
  - `GET /atletica` (`atletica`) -> `AtleticaController@index`
  - `GET /sobre` (`about`) -> `AboutController@index`
- **Conteúdo Portado da Base Legada (`old/`):**
  - **Atlética Chronos:** Apresentação da atlética de Ciência da Computação da Estácio, missão esportiva/integração e membros da diretoria.
  - **Sobre Nós:** Apresentação do NerdHub como portal acadêmico e vitrine dos 5 desenvolvedores originais (Bruno, Filipe, Jhenefer, Gabriel, Nicacio).

#### Suíte de Testes: `tests/Feature/InstitutionalPagesTest.php`

| # | Cenário de Teste | Tipo | Objetivo / Ação | Asserções Esperadas |
|---|------------------|------|-----------------|---------------------|
| 1 | `atletica_page_can_be_rendered_with_status_200` | Smoke / Tier 1 | `GET /atletica`. | Status 200, rota `route('atletica')` acessível. |
| 2 | `atletica_page_displays_chronos_branding_and_mission` | Core / Tier 2 | `GET /atletica`. | Visualiza "Nossa Atlética Chronos", informações de integração esportiva e logos. |
| 3 | `about_page_can_be_rendered_with_status_200` | Smoke / Tier 1 | `GET /sobre`. | Status 200, rota `route('about')` acessível. |
| 4 | `about_page_displays_nerdhub_mission_and_project_purpose` | Core / Tier 2 | `GET /sobre`. | Visualiza "Sobre o NerdHub", "Nossa Missão" e contexto do curso de Ciência da Computação. |
| 5 | `about_page_lists_all_five_student_developers` | Core / Tier 2 | `GET /sobre`. | Visualiza os 5 desenvolvedores (Bruno, Filipe, Jhenefer, Gabriel, Nicacio) com cargos e links de GitHub/LinkedIn. |
| 6 | `header_and_footer_contain_valid_links_to_institutional_pages` | Core / Tier 2 | `GET /`. | Links para as páginas institucionais estão presentes e funcionais na navegação/rodapé. |

---

## 4. Matriz de Cobertura de Testes (Tiers 1 a 3)

| Módulo Público | Arquivo de Teste | Sanity (Tier 1) | Core (Tier 2) | Edge/Defesa (Tier 3) | Total de Testes |
|---|---|:---:|:---:|:---:|:---:|
| **Notícias** | `tests/Feature/NewsTest.php` | 1 | 5 | 2 | **8** |
| **Eventos** | `tests/Feature/EventTest.php` | 1 | 4 | 2 | **7** |
| **Educadores** | `tests/Feature/EducatorTest.php` | 1 | 4 | 1 | **6** |
| **PodPink** | `tests/Feature/PodpinkTest.php` | 2 | 2 | 2 | **6** |
| **Projetos LTD** | `tests/Feature/ProjectTest.php` | 1 | 5 | 2 | **8** |
| **Institucionais** | `tests/Feature/InstitutionalPagesTest.php` | 2 | 4 | 0 | **6** |
| **TOTAL M2 PÚBLICO** | — | **8** | **24** | **9** | **41** |

---

## 5. Mocking do YouTube Data API v3 (Guia Passo a Passo)

Para o desenvolvedor júnior que vai implementar os testes do PodPink, aqui está o padrão exato de como mockar o `Http::fake()` do Laravel:

```php
use Illuminate\Support\Facades\Http;

test('podpink renders video cards when youtube api returns items', function () {
    // 1. Mockamos os 2 endpoints consumidos pelo YoutubeService
    Http::fake([
        'https://www.googleapis.com/youtube/v3/channels*' => Http::response([
            'items' => [
                [
                    'contentDetails' => [
                        'relatedPlaylists' => [
                            'uploads' => 'UU7IRhFKod3OZa521a1BkljQ',
                        ],
                    ],
                ],
            ],
        ], 200),

        'https://www.googleapis.com/youtube/v3/playlistItems*' => Http::response([
            'items' => [
                [
                    'id' => ['videoId' => 'video_test_123'],
                    'snippet' => [
                        'title' => 'PodPink Ep #01 - Mulheres na TI',
                        'publishedAt' => '2026-08-20T14:00:00Z',
                        'resourceId' => ['videoId' => 'video_test_123'],
                        'thumbnails' => [
                            'medium' => ['url' => 'https://img.youtube.com/vi/video_test_123/mqdefault.jpg'],
                        ],
                    ],
                ],
            ],
        ], 200),
    ]);

    // 2. Fazemos a requisição GET
    $response = $this->get('/podpink');

    // 3. Asserções
    $response->assertOk();
    $response->assertSee('PodPink Ep #01 - Mulheres na TI');
    $response->assertSee('https://www.youtube.com/watch?v=video_test_123');
});
```

---

## 6. Conclusão e Próximos Passos

O mapeamento e desenho da suíte de testes de todos os módulos públicos está 100% completo, consistente e alinhado com as diretrizes do Milestone 2 e do `PROJECT.md`.

O implementador do Milestone 2 agora possui as especificações exatas de cada asserção, contrato e edge case necessário para criar e rodar a suíte completa com aprovação total (100% passing).
