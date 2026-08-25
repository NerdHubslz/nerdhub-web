# DISPATCH — 2026-08-25T17:53:32Z

Você é o Worker implementador do Milestone 2 (M2 - Public Modules & Feature Parity).
Seu diretório de trabalho é: `/home/bruno/Projetos/nerdhub-web/.agents/worker_m2`.

Tarefas de implementação no Milestone 2:
1. **Ajustes de Infraestrutura e Modelos:**
   - Em `phpunit.xml`, adicionar `<env name="APP_KEY" value="base64:4qA7BsqG1dE2p2K9M6oU4PzQ3lT9sY7W+H8nO4rL1kM="/>`.
   - Em `tests/Pest.php`, adicionar `$this->withoutVite();` no `beforeEach()` para testes em `Feature`.
   - Em `tests/Feature/AdversarialM1Test.php`, remover a declaração duplicada `uses(...)`.
   - Em `app/Models/Role.php`, adicionar `protected $fillable = ['name', 'description'];`.
   - Em `app/Models/Project.php`, adicionar `client_name` ao `$fillable` e o accessor `getMemberCountAttribute()`.
2. **Módulo LTD (Projetos & Membros):**
   - Em `app/Http/Controllers/ProjectController.php`, implementar o filtro de status (`all`, `in-progress` / `Em andamento`, `completed` / `Concluído`) com eager loading `with('users')`.
   - Em `resources/views/ltd/index.blade.php`, tornar o `<select>` de filtro dinâmico com `onchange` e marcação `selected`.
   - Em `resources/views/ltd/show.blade.php`, iterar sobre `$project->users` para renderizar membros reais com avatares e posições.
3. **Páginas Institucionais & Views:**
   - Criar `app/Http/Controllers/AtleticaController.php` e `app/Http/Controllers/AboutController.php`.
   - Criar `resources/views/atletica.blade.php` (Atlética Chronos com manifesto, logo e diretoria) e `resources/views/about.blade.php` (Sobre o NerdHub com missão, história e desenvolvedores discentes com fotos em `public/images/sobre/`).
   - Em `routes/web.php`, registrar as rotas públicas `/atletica` (`name('atletica')`) e `/sobre` (`name('about')`).
   - Integrar os links de `/atletica` e `/sobre` no menu de navegação e rodapé.
   - Deletar as views órfãs `resources/views/news.blade.php` e `resources/views/news-show.blade.php`.
4. **Testes Automatizados:**
   - Criar `tests/Feature/ProjectTest.php`.
   - Criar `tests/Feature/InstitutionalPagesTest.php`.
   - Criar `tests/Feature/NewsTest.php`.
   - Criar `tests/Feature/EventTest.php`.
   - Criar `tests/Feature/EducatorTest.php`.
   - Criar `tests/Feature/PodpinkTest.php` (usando `Http::fake()` para chamadas da API do YouTube).
5. **Verificação:**
   - Executar a suíte de testes completa (`php artisan test`) e garantir 100% de aprovação verde em SQLite `:memory:`.
6. **Entrega:**
   - Escrever relatório de alterações em `/home/bruno/Projetos/nerdhub-web/.agents/worker_m2/changes.md` e handoff em `/home/bruno/Projetos/nerdhub-web/.agents/worker_m2/handoff.md`.
   - Atualizar seu `progress.md` e notificar o orquestrador.
