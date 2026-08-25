# 🚀 Relatório de Análise e Inventário de Funcionalidades — NerdHub Web

> **Autor:** Explorer 2 (Feature & State Explorer)  
> **Data:** 25/08/2026  
> **Projeto:** NerdHub Web (`/home/bruno/Projetos/nerdhub-web`)  
> **Público-alvo / Tom:** Desenvolvedor Sênior orientando Desenvolvedor Júnior (linguagem simples, clara e didática).

---

## 1. 🎓 Resumo Executivo e Visão Geral da Arquitetura

Fala, dev! Se você acabou de chegar no projeto **NerdHub Web**, seja muito bem-vindo! Como seu colega sênior, vou te explicar passo a passo como este sistema foi construído, onde cada peça se encaixa e quais são os pontos fortes e os que precisam da nossa atenção.

O **NerdHub Web** é um portal acadêmico e comunitário desenvolvido para o curso de **Ciência da Computação do Centro Universitário Estácio São Luís**. Ele funciona como um "ponto de encontro digital" para estudantes, professores, laboratórios de extensão e iniciativas da comunidade acadêmica.

### Qual é a arquitetura básica do projeto?
Diferente de sistemas que separam completamente o front-end (React/Vue como SPA) e o back-end (uma API REST isolada), o NerdHub Web utiliza uma **arquitetura monolítica moderna**:
1. **Back-end & Renderização:** **Laravel 12** (PHP 8.2+) com **Blade Templates**. O servidor processa os dados no banco de dados e já devolve o HTML pronto para o navegador (Server-Side Rendering — SSR).
2. **Painel Administrativo:** **Filament 4.0**, uma ferramenta incrível do ecossistema Laravel que gera automaticamente telas administrativas (CRUDs) completas, ricas e responsivas.
3. **Front-end & Reatividade:** **Alpine.js 3.4+** e **TailwindCSS 3.1** (com suporte ao Tailwind 4 nos scripts). O Alpine.js cuida daquelas pequenas interações da interface onde não queremos recarregar a página (como alternar abas de galeria, abrir menu no celular e controlar o modo escuro).
4. **Autenticação:** **Laravel Breeze** (baseado em sessões e cookies seguros).
5. **Integrações:** **YouTube Data API v3** com serviço customizado e cache em memória/disco via Laravel Cache.

---

## 2. 🎯 Objetivos de Negócio do NerdHub Web

O NerdHub Web foi desenhado para atender às seguintes necessidades da comunidade acadêmica:

1. **Centralização de Comunicação:** Acabar com o problema de avisos e notícias perdidas em grupos de WhatsApp ou murais físicos, oferecendo um portal oficial de notícias do curso.
2. **Divulgação e Gestão de Eventos:** Divulgar hackathons, workshops, palestras e meetups técnicos, com contagem regressiva e links para inscrições (Sympla, Eventbrite, etc.).
3. **Vitrine de Projetos (LTD):** Dar visibilidade aos projetos de software e inovação criados pelos estudantes no **Laboratório de Transformação Digital (LTD)** da Estácio.
4. **Visibilidade e Valorização Feminina (PodPink):** Oferecer um espaço próprio e integrado para o podcast **PodPink**, que debate a presença das mulheres no mercado de TI, integrando vídeos diretamente do canal do YouTube.
5. **Aproximação com o Corpo Docente:** Apresentar a coordenação e os professores do curso de Ciência da Computação, suas áreas de especialidade e biografias.
6. **Integração com a Vida Universitária (Atlética Chronos):** No projeto original/histórico, dar espaço para eventos esportivos e de integração da atlética acadêmica.

---

## 3. 📋 Inventário Exaustivo de Funcionalidades (Feature Inventory)

Abaixo temos o catálogo completo de cada tela e módulo do sistema, categorizado pelo estado atual de implementação.

### Tabela Resumo de Funcionalidades

| Módulo / Funcionalidade | Rota / Local | Status Atual | Detalhes Técnicos |
| :--- | :--- | :--- | :--- |
| **Página Inicial (Home)** | `GET /` | ✅ Implementado | Banner, seção Sobre, últimas 4 notícias, próximos 3 eventos. |
| **Listagem de Notícias** | `GET /news` | ✅ Implementado | Paginação (10/pág), filtro por categoria lateral, contagem de posts. |
| **Leitura de Notícia** | `GET /news/{slug}` | ✅ Implementado | Visualização da matéria com imagem de capa, autor, data e HTML formatado. |
| **Listagem de Eventos** | `GET /events` | ✅ Implementado | Separado em "Próximos Eventos" e "Eventos Passados" (em escala de cinza). |
| **Detalhes do Evento** | `GET /events/{slug}` | ✅ Implementado | Banner, descrição rica, countdown de início e botão para inscrição externa. |
| **Portal do LTD (Projetos)** | `GET /ltd` | 🟡 Parcial / UI Mock | Apresentação do laboratório e coordenação, listagem de cards. *O filtro de status é mockado.* |
| **Detalhes do Projeto LTD** | `GET /ltd/{id}` | 🟡 Parcial | Apresenta dados, galeria e documentos via Alpine.js. *Membros da equipe usam avatares genéricos e propriedade inexistente.* |
| **Corpo Docente (Educadores)** | `GET /educadores` | ✅ Implementado | Destaque automático para a Coordenação e grid paginado dos professores. |
| **Portal PodPink** | `GET /podpink` | ✅ Implementado | Cards das hosts, integração com YouTube Data API e cache de 12h. |
| **Autenticação (Login/Registro)** | `/login`, `/register`, etc. | ✅ Implementado | Fluxo completo do Laravel Breeze (login, registro, esqueci a senha, verificação). |
| **Painel de Perfil do Aluno** | `GET /profile` | ⚠️ Incompleto & Bug | Permite editar nome/email e senha. *Falta middleware de autenticação na rota e faltam campos como bio/avatar.* |
| **Painel Admin - Categorias** | `GET /admin/categories` | ✅ Implementado | CRUD completo no Filament 4 com geração de slug automática. |
| **Painel Admin - Notícias** | `GET /admin/news` | ✅ Implementado | CRUD completo com RichEditor, upload de imagens e relacionamentos. |
| **Painel Admin - Projetos** | `GET /admin/projects` | ✅ Implementado | CRUD completo com múltiplos uploads, tags e seleção de membros. |
| **Painel Admin - Eventos** | `GET /admin/events` | ✅ Implementado | CRUD completo com datas/horários, banner e link de inscrição. |
| **Painel Admin - Usuários** | `GET /admin/users` | ✅ Implementado | CRUD completo com controle de senha, avatar e biografia. |
| **Controle de Acesso Admin (RBAC)**| `app/Models/User.php` | 🚨 Vulnerabilidade | Qualquer usuário registrado acessa `/admin` (`canAccessPanel` retorna `true`). |
| **Página da Atlética Chronos** | Não implementado no Laravel | ❌ Não Migrado | Existia no projeto antigo (`old/atletica.html.twig`), mencionada no rodapé. |
| **Página Sobre / Desenvolvedores**| Não implementado no Laravel | ❌ Não Migrado | Existia no projeto antigo (`old/sobre.html.twig`) com os membros criadores. |

---

## 4. 🗺️ Mapeamento Detalhado de Rotas, Controladores e Views

### 4.1. Rotas Públicas (Visitantes e Alunos)

```
[GET] /
├── Controller: App\Http\Controllers\HomeController@index
├── Models Usados: News (limit 4), Event (start_time >= now, limit 3)
└── View: resources/views/home.blade.php
    ├── Componentes: <x-app-layout>, <x-nerdhub.card-news>, <x-nerdhub.footer>
    └── Funcionalidade: Hub central com hero, propósito e destaques de conteúdo.

[GET] /news
├── Controller: App\Http\Controllers\NewsController@index
├── Query Params: ?category={slug}
├── Models Usados: News (paginado 10), Category (withCount('news'))
└── View: resources/views/news/index.blade.php
    └── Funcionalidade: Grid de notícias com sidebar de categorias e contadores automáticos.

[GET] /news/{news:slug}
├── Controller: App\Http\Controllers\NewsController@show
├── Route Model Binding: Por campo 'slug'
└── View: resources/views/news/show.blade.php
    └── Funcionalidade: Leitura da notícia com parser de HTML/Markdown via Tailwind Typography (@tailwindcss/typography).

[GET] /events
├── Controller: App\Http\Controllers\EventController@index
├── Models Usados: Event (separados por start_time >= now e start_time < now)
└── View: resources/views/events/index.blade.php
    └── Funcionalidade: Lista de eventos com badge temporal ('HOJE', 'em X dias', etc.).

[GET] /events/{event:slug}
├── Controller: App\Http\Controllers\EventController@show
├── Route Model Binding: Por campo 'slug'
└── View: resources/views/events/show.blade.php
    └── Funcionalidade: Página imersiva de detalhes do evento, contagem regressiva e CTA de inscrição externa.

[GET] /ltd
├── Controller: App\Http\Controllers\ProjectController@index
├── Models Usados: Project::all()
└── View: resources/views/ltd/index.blade.php
    └── Funcionalidade: Apresentação do LTD, card do Coordenador Arlison Wady e grid de projetos via `<x-project-card>`.

[GET] /ltd/{project}
├── Controller: App\Http\Controllers\ProjectController@show
├── Route Model Binding: Por ID
└── View: resources/views/ltd/show.blade.php
    └── Funcionalidade: Detalhes do projeto, barra de progresso em %, abas de Galeria e Documentos controladas por Alpine.js (`x-data="{ activeTab: 'gallery' }"`).

[GET] /educadores
├── Controller: App\Http\Controllers\EducatorController@index
├── Query Logic: Usuários com role 'Educador', separando o Coordenador (`position LIKE %Coordenad%`)
└── View: resources/views/educators/index.blade.php
    └── Funcionalidade: Destaque do Coordenador e lista paginada de professores do curso.

[GET] /podpink
├── Controller: App\Http\Controllers\PodpinkController@index
├── Service: App\Services\YoutubeService@getLatestVideos(4)
└── View: resources/views/podpink.blade.php
    └── Funcionalidade: Apresentação das hosts (Jhenefer Amorim e Alynne Porto), lista de vídeos do canal e CTA do YouTube.
```

### 4.2. Rotas de Autenticação e Perfil (Laravel Breeze)

```
[GET/POST] /login              -> AuthenticatedSessionController (Inicia sessão do usuário)
[GET/POST] /register           -> RegisteredUserController (Cria conta no banco)
[GET/POST] /forgot-password    -> PasswordResetLinkController (Envia link de redefinição)
[GET/POST] /reset-password     -> NewPasswordController (Atualiza a senha via token)
[GET]      /dashboard          -> Closure retornando 'dashboard' (Protegido por auth + verified)
[GET]      /profile            -> ProfileController@edit (Tela de configurações da conta)
[PATCH]    /profile            -> ProfileController@update (Salva alterações de nome e e-mail)
[DELETE]   /profile            -> ProfileController@destroy (Exclui a conta e encerra sessão)
[POST]     /logout             -> AuthenticatedSessionController@destroy (Encerra a sessão)
```

### 4.3. Painel Administrativo Filament 4 (`/admin`)

O painel é registrado em `app/Providers/Filament/AdminPanelProvider.php` com o path `/admin`. Ele conta com 5 Resources completos:

1. **Categories (`/admin/categories`)**:
   - `CategoryResource.php`, `CategoryForm.php`, `CategoriesTable.php`
   - Campos: Nome da Categoria, Slug (com preenchimento automático no evento `live(onBlur: true)`).
2. **News (`/admin/news`)**:
   - `NewsResource.php`, `NewsForm.php`, `NewsTable.php`
   - Campos: Título, Slug (read-only sincronizado), Conteúdo (RichEditor com formatação de texto e links), Imagem de Capa (upload para pasta `news-images`), Categoria (`category_id`), Autor (`autor` referenciando `users.id`, padrão `auth()->id()`).
3. **Projects (`/admin/projects`)**:
   - `ProjectResource.php`, `ProjectForm.php`, `ProjectsTable.php`
   - Campos: Nome do Projeto, Nome do Cliente, Tipo de Cliente (Select: Projeto Interno / Projeto para Comunidade), Status (Select: Em andamento, Concluído, Pausado, Cancelado), Descrição, Data de Início, Progresso (0 a 100%), Membros da Equipe (Select múltiplo relacional `users`), Tags de Tecnologias (TagsInput), Imagem Principal, Galeria de Imagens (Upload múltiplo organizado por ID), Documentos (Upload múltiplo com validação de extensões: PDF, DOC, DOCX, ZIP, TXT, Imagens).
4. **Events (`/admin/events`)**:
   - `EventResource.php`, `EventForm.php`, `EventsTable.php`
   - Campos: Título, Slug automático, Descrição (RichEditor), Data/Hora de Início (`start_time`), Data/Hora de Término (`end_time`), Localização (presencial ou online), Imagem de Banner (upload para `event-banners`), Link de Inscrição externa (URL validada).
5. **Users (`/admin/users`)**:
   - `UserResource.php`, `UserForm.php`, `UsersTable.php`
   - Campos: Nome Completo, Sobrenome (`last_name`), E-mail, Senha (criptografada com bcrypt/hash do Laravel), Cargo / Posição (`position`), Data de Verificação de E-mail, Foto de Perfil (Avatar com ferramenta de corte circular integrada do Filament), Biografia (`bio`).

---

## 5. 🧠 Gerenciamento de Estado, Sessão e Autenticação

Como júnior, é comum ter a dúvida: *"Cadê o Redux ou o Pinia nesse projeto?"*.  
Aqui no ecossistema Laravel tradicional, o gerenciamento de estado é dividido em três camadas bem definidas e simples:

### 5.1. Estado de Servidor (Server State)
- O estado principal reside no **Banco de Dados Relacional** através do **Eloquent ORM**.
- As requisições HTTP buscam os dados mais recentes diretamente nos Controllers e injetam nas Views Blade.

### 5.2. Estado de Sessão e Autenticação (Session State)
- A autenticação é gerenciada pelas sessões nativas do Laravel (`Illuminate\Session\Middleware\StartSession`).
- Quando o usuário faz login, um cookie criptografado e seguro (`laravel_session`) é gravado no navegador.
- Toda requisição subsequente envia o cookie, permitindo que a aplicação saiba quem é o usuário logado via `Auth::user()` ou `$request->user()`.
- Há proteção contra CSRF em todos os formulários via `@csrf` (`VerifyCsrfToken`).

### 5.3. Estado de Cliente & Interface (Client UI State com Alpine.js)
O Alpine.js é utilizado como uma biblioteca reativa leve (micro-estado declarativo):
1. **Menu Mobile:** `x-data="{ open: false }"` em `layouts/navigation.blade.php` para abrir e fechar a barra de navegação no celular.
2. **Abas de Projeto:** `x-data="{ activeTab: 'gallery' }"` em `ltd/show.blade.php` para alternar sem recarregar a página entre a Galeria de Fotos e os Documentos para Download.
3. **Feedback Temporário:** `x-data="{ show: true }"` com timer de 2 segundos para mensagens de sucesso de atualização de perfil.
4. **Tema Dark/Light:** Script em `layouts/app.blade.php` sincronizado com o `localStorage` (`color-theme`) e a preferência do sistema operacional (`prefers-color-scheme`).

---

## 6. 🗄️ Modelagem de Dados e Relacionamentos

O banco de dados foi estruturado com as seguintes tabelas e relacionamentos:

```
[ users ]
  ├── id (PK)
  ├── name, last_name, email, password
  ├── bio, position, avatar
  ├── email_verified_at, remember_token, timestamps
  └── Relacionamentos:
      ├── BelongsToMany(Role::class) através de [ role_user ]
      ├── BelongsToMany(Project::class) através de [ project_user ]
      └── HasMany(News::class, 'autor')

[ roles ]
  ├── id (PK)
  ├── name (ex: 'Educador', 'Admin')
  ├── description
  └── Relacionamentos: BelongsToMany(User::class)

[ categories ]
  ├── id (PK)
  ├── name, slug
  └── Relacionamentos: HasMany(News::class)

[ news ]
  ├── id (PK)
  ├── titulo, slug, conteudo, imagem_url
  ├── autor (FK -> users.id, cascade)
  ├── category_id (FK -> categories.id, nullOnDelete)
  └── Relacionamentos: BelongsTo(User::class), BelongsTo(Category::class)

[ projects ]
  ├── id (PK)
  ├── name, description, client_name, client_type, status
  ├── start_date, progress (int 0-100)
  ├── technologies (JSON array)
  ├── image, gallery (JSON array), documents (JSON array)
  └── Relacionamentos: BelongsToMany(User::class) através de [ project_user ]

[ events ]
  ├── id (PK)
  ├── title, slug, description
  ├── start_time (datetime), end_time (datetime)
  ├── location, banner_image, registration_link
  └── Timestamps
```

---

## 7. 🌐 Integrações Externas e APIs

### 7.1. YouTube Data API v3 (`YoutubeService`)
- **Arquivo:** `app/Services/YoutubeService.php`
- **Objetivo:** Buscar os vídeos mais recentes publicados no canal oficial do **PodPink**.
- **Como funciona:**
  1. O serviço lê as credenciais em `config/services.php` (`YOUTUBE_API_KEY` e `YOUTUBE_CHANNEL_ID`).
  2. Ele primeiro busca o ID da playlist de uploads do canal através do endpoint `/channels`.
  3. Depois busca os últimos vídeos via endpoint `/playlistItems`.
  4. **Estratégia de Cache:** Para economizar a cota gratuita do Google e evitar lentidão na página, os dados são cacheados por **12 horas (43.200 segundos)** usando `Cache::remember()`.
  5. **Tratamento de Falhas:** Caso a API Key não esteja configurada ou ocorra erro de rede, o serviço captura a exceção, registra log de aviso/erro e retorna um array vazio `[]` para que a tela continue funcionando com uma mensagem amigável sem quebrar o sistema.

---

## 8. 🚨 Gaps, Inconsistências e Débitos Técnicos Encontrados

Durante nossa análise aprofundada do código, encontramos alguns pontos críticos que precisam de correção. Vamos listar para você entender exatamente o que acontece:

### 1. 🛑 Falha Crítica de Autorização no Painel Filament (`/admin`)
- **Onde:** `app/Models/User.php` (linha 62-65):
  ```php
  public function canAccessPanel(Panel $panel): bool
  {
      return true; // PERIGO!
  }
  ```
- **Problema:** Qualquer pessoa que criar uma conta comum pela tela de registro pública (`/register`) conseguirá acessar a rota `/admin` e poderá criar, editar ou apagar qualquer notícia, evento, projeto ou usuário.
- **Solução Recomendada:** Validar se o usuário possui a role de administrador, por exemplo:
  ```php
  return $this->roles()->where('name', 'Admin')->exists();
  ```

### 2. ⚠️ Rota `/profile` Sem Middleware de Autenticação
- **Onde:** `routes/web.php` (linhas 32-35):
  ```php
  //todo adicionar midware de auth
  Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
  ```
- **Problema:** As rotas de perfil estão soltas sem o middleware `auth`. Se um visitante não autenticado acessar `/profile`, o `ProfileController` chamará `$request->user()`, que retornará `null`, gerando uma exceção fatal de PHP no navegador.
- **Solução Recomendada:** Envolver as rotas de perfil no grupo `Route::middleware('auth')->group(...)`.

### 3. 🐛 Bug de HTML Inválido na Barra de Navegação (Links Aninhados)
- **Onde:** `resources/views/layouts/navigation.blade.php` (linhas 22-27):
  ```html
  <x-nav-link :href="route('ltd')" :active="request()->routeIs('ltd')">
      {{ __('LTD') }}
      <x-nav-link :href="route('podpink')" :active="request()->routeIs('podpink')">
          {{ __('PodPink') }}
      </x-nav-link>
  </x-nav-link>
  ```
- **Problema:** O link do PodPink está dentro da tag do link do LTD, gerando `<a><a></a></a>`. Isso quebra a semântica do DOM, pode causar cliques duplos inesperados e falhas de acessibilidade.
- **Solução Recomendada:** Desaninhar as tags para que fiquem lado a lado como irmãs no flex container.

### 4. 🧩 Filtro de Projetos Mockado na Página do LTD
- **Onde:** `resources/views/ltd/index.blade.php` (linhas 44-48).
- **Problema:** Há um elemento `<select>` de filtro ("Todos os projetos", "Em andamento", "Concluídos"), mas ele não tem formulário, nem parâmetro GET, nem reatividade com Alpine.js. Ele é puramente decorativo no momento.
- **Solução Recomendada:** Adicionar suporte a query param no `ProjectController` (ex: `?status=completed`) e submeter no evento `change` do select, ou filtrar localmente com Alpine.js.

### 5. 👥 Exibição de Membros em `ltd/show.blade.php`
- **Onde:** `resources/views/ltd/show.blade.php` (linhas 92-98).
- **Problema:** O template tenta ler `$project->member_count` (que não existe no Model) e usa um loop com avatares genéricos do `ui-avatars.com`. O relacionamento real com os usuários já existe (`$project->users`), mas não está sendo iterado na view.
- **Solução Recomendada:** Iterar sobre `$project->users` e exibir os nomes e avatares reais dos alunos cadastrados.

### 6. 🗑️ Arquivos Blade Órfãos na Raiz de Views
- **Onde:** `resources/views/news.blade.php` e `resources/views/news-show.blade.php`.
- **Problema:** São versões antigas. O `NewsController` agora renderiza `resources/views/news/index.blade.php` e `resources/views/news/show.blade.php`. Manter esses arquivos soltos gera confusão na manutenção.

### 7. 🏛️ Funcionalidades Históricas Não Migradas da Pasta `old/`
- **Atlética Chronos (`old/atletica.html.twig`):** Página com história da atlética e membros da diretoria. O rodapé atual ainda faz referência ao Instagram da atlética, mas a página não foi criada no Laravel.
- **Página Sobre (`old/sobre.html.twig`):** Página com os membros fundadores e desenvolvedores do NerdHub.

---

## 9. 💡 Recomendações e Próximos Passos Sugeridos

Para evoluir o projeto com excelência e segurança, sugerimos a seguinte ordem de prioridade para os próximos ciclos de desenvolvimento:

1. **Prioridade 1 — Segurança e Estabilidade Imediata:**
   - Proteger o painel Filament (`canAccessPanel`) para permitir apenas administradores.
   - Proteger a rota `/profile` com o middleware `auth`.
   - Corrigir o link aninhado do menu em `navigation.blade.php`.
2. **Prioridade 2 — Refinamento de Funcionalidades Existentes:**
   - Implementar o filtro funcional de status na página de projetos do LTD (`/ltd`).
   - Conectar a exibição dos membros reais da equipe na página de detalhes do projeto (`/ltd/{id}`).
   - Limpar as views duplicadas na raiz de `resources/views/`.
   - Expandir a edição de perfil do usuário comum para permitir atualizar Bio, Cargo e Avatar.
3. **Prioridade 3 — Novas Telas e Features de Negócio:**
   - Criar a página e módulo da **Atlética Chronos** (`/atletica`).
   - Criar a página institucional **Sobre o NerdHub / Desenvolvedores** (`/sobre`).
   - Implementar recursos futuros de eventos descritos em `IDEA_EVENTOS.md` (emissão de certificados, check-in QR Code).

---

*Fim do Relatório de Análise — NerdHub Web.*
