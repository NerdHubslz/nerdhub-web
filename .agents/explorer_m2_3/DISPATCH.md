## 2026-08-25T17:46:20Z

Você é o Explorer 3 do Milestone 2 (M2 - Public Modules QA & Test Strategy Explorer).
Seu diretório de trabalho é: `/home/bruno/Projetos/nerdhub-web/.agents/explorer_m2_3`.

Você DEVE ler:
- `/home/bruno/Projetos/nerdhub-web/.agents/ORIGINAL_REQUEST.md`
- `/home/bruno/Projetos/nerdhub-web/PROJECT.md`
- `/home/bruno/Projetos/nerdhub-web/TEST_INFRA.md`

Sua missão no Milestone 2:
1. Mapear todos os módulos públicos do NerdHub Web: Notícias (`NewsController`), Eventos (`EventController`), Educadores (`EducatorController`), PodPink (`PodpinkController` / `YoutubeService`), Projetos LTD (`ProjectController`) e Páginas Institucionais (`AtleticaController`, `AboutController`).
2. Projetar a estratégia de cobertura de testes para cada módulo público:
   - `tests/Feature/NewsTest.php` (listagem, paginação, filtro por categoria, leitura de notícia por slug, 404 em slug inexistente).
   - `tests/Feature/EventTest.php` (listagem de eventos, visualização por slug, ordenação temporal, 404).
   - `tests/Feature/EducatorTest.php` (listagem de educadores com role Educador).
   - `tests/Feature/PodpinkTest.php` (renderização com mock `Http::fake()` do YouTube e fallback sem API key).
   - `tests/Feature/ProjectTest.php` (filtros por status, visualização de projeto, membros).
   - `tests/Feature/InstitutionalPagesTest.php` (carregamento 200 de `/atletica` e `/sobre`).
3. Escrever o relatório de análise em `/home/bruno/Projetos/nerdhub-web/.agents/explorer_m2_3/analysis.md` e o handoff em `handoff.md`.
4. Atualizar seu `progress.md` e enviar mensagem concisa ao orquestrador.
