# Handoff Report: Milestone 2 — Institutional Pages & Legacy Porting

## 1. Observation
- **Arquivos Legados:**
  - `old/atletica.html.twig` (linhas 1-107): Contém template Twig da Atlética Chronos, logo em `assets/img/logos/atletica.png`, texto descritivo e loop de membros (`membro.nome`, `membro.cargo`, `membro.instagramUrl`, `membro.foto`).
  - `old/sobre.html.twig` (linhas 1-141): Contém seções "Nossa Missão", "O Projeto", imagem `assets/img/sobre/Design sem nome (3).png` e 5 desenvolvedores (Bruno, Filipe, Jhenefer, Gabriel, Nicacio) com fotos em `assets/img/sobre/` e links de redes sociais.
- **Assets Disponíveis em `public/`:**
  - `public/images/logos/atletica.png`
  - `public/images/sobre/Design sem nome (3).png`, `public/images/sobre/bruno.jpg`, `public/images/sobre/filipe.jpg`, `public/images/sobre/jheny.jpg`, `public/images/sobre/biel.jpg`, `public/images/sobre/nicacio.jpg`.
  - `public/images/membros_atletica/` com 9 fotos (`alynne.jpeg`, `chagas.jpeg`, `cibelle.jpeg`, `crisler.jpeg`, `gabriel.jpeg`, `joao-lucas.jpeg`, `kathe.jpeg`, `moises.jpeg`, `thiago.jpeg`).
- **Rotas Atuais em `routes/web.php` (linhas 1-38):**
  - Rotas `/atletica` e `/sobre` não existem atualmente.
- **Menu e Layout em `resources/views/layouts/`:**
  - `navigation.blade.php` (linhas 16-34 e 106-124): Lista links para Home, Notícias, LTD, PodPink, Eventos e Educadores. Faltam links para Atlética e Sobre.
  - `components/nerdhub/footer.blade.php` (linhas 1-33): Contém seções de Créditos, Sobre o Curso e Contato com links de exemplo/âncoras `#`.
- **Views Órfãs:**
  - `resources/views/news.blade.php` e `resources/views/news-show.blade.php` existem na raiz, enquanto o `NewsController` (linhas 30 e 54) renderiza `news.index` (`resources/views/news/index.blade.php`) e `news.show` (`resources/views/news/show.blade.php`). Busca global por `news-show` confirmou ausência total de referências ativas.
- **Modelos e Roles:**
  - `app/Models/User.php` possui campos `name`, `last_name`, `email`, `bio`, `position`, `avatar` e relação `roles()` (BelongsToMany para `Role`).

## 2. Logic Chain
1. A partir da observação dos templates em `old/atletica.html.twig` e `old/sobre.html.twig`, identificamos todos os textos, imagens, links e estrutura de layout que constituem a identidade institucional da plataforma.
2. A partir da existência de imagens limpas e prontas em `public/images/sobre/` e `public/images/logos/atletica.png`, sabemos que o frontend pode renderizar diretamente os assets via `asset('images/...')` sem necessidade de mover arquivos.
3. A partir do padrão estabelecido no `EducatorController` e na model `User`, projetamos `AtleticaController` para carregar membros da Atlética de forma dinâmica via `$members = User::whereHas('roles', fn($q) => $q->where('name', 'Atletica'))->paginate(9)`, mantendo compatibilidade com o banco de dados e permitindo estado vazio limpo.
4. A partir da análise do `NewsController` e das rotas `news.index`/`news.show`, provamos que `resources/views/news.blade.php` e `resources/views/news-show.blade.php` são arquivos órfãos sem uso no sistema, cuja remoção deixará o diretório de views padronizado.
5. A partir do contrato de navegação em `tests/Feature/NavigationTest.php` e `PROJECT.md`, projetamos a adição dos links nos menus desktop/mobile e rodapé, e a criação de `tests/Feature/InstitutionalPagesTest.php` cobrindo 8+ cenários nos Tiers 1, 2 e 3.

## 3. Caveats
- No banco de dados de desenvolvimento ou testes em memória (`:memory:`), a role `Atletica` pode não existir inicialmente a menos que seja criada pelo seeder ou nos testes. Por isso, a view `atletica.blade.php` foi projetada com tratamento seguro de estado vazio (`@empty` / `if ($members->isEmpty())`).
- Os ícones sociais na página Sobre usavam `ion-icon` no Twig legado. Projetamos a substituição por SVG inline puro para evitar dependências de scripts externos de terceiros e garantir carregamento rápido e sem layout shifts.

## 4. Conclusion
O plano de porting e modernização das páginas institucionais está 100% detalhado e pronto para implementação:
1. Criar `app/Http/Controllers/AtleticaController.php` e `app/Http/Controllers/AboutController.php`.
2. Criar `resources/views/atletica.blade.php` e `resources/views/about.blade.php` com Tailwind CSS e Dark Mode nativo.
3. Registrar as rotas nomeadas `atletica` e `about` em `routes/web.php`.
4. Incluir os links de navegação em `resources/views/layouts/navigation.blade.php` e `resources/views/components/nerdhub/footer.blade.php`.
5. Deletar as views órfãs `resources/views/news.blade.php` e `resources/views/news-show.blade.php`.
6. Implementar a suíte de testes `tests/Feature/InstitutionalPagesTest.php`.

## 5. Verification Method
- **Verificação das Rotas:**
  - `php artisan route:list --name=atletica`
  - `php artisan route:list --name=about`
- **Execução dos Testes Feature:**
  - `php artisan test --filter=InstitutionalPagesTest`
  - `php artisan test --filter=NavigationTest`
- **Verificação de Ausência de Órfãos:**
  - Confirmar que `test -f resources/views/news.blade.php` e `test -f resources/views/news-show.blade.php` retornam falso.
- **Inspeção Visual / Renderização:**
  - Acessar `/atletica` e verificar o card hero da Atlética Chronos, lista de membros/estado vazio e links.
  - Acessar `/sobre` e verificar as seções Missão, O Projeto, imagem institucional e os 5 desenvolvedores com links e cargos.
