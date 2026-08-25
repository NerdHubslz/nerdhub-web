# Relatório de Análise Arquitetural e Codebase — NerdHub Web

**Data:** 25 de Agosto de 2026  
**Autor:** Explorer 1 (Codebase & Architecture Explorer)  
**Projeto:** NerdHub Web (`nerdhub-web`)  

---

## 1. Visão Geral do Projeto

O **NerdHub Web** é uma plataforma/portal web acadêmico e comunitário concebido e mantido por estudantes e docentes do curso de **Ciência da Computação da Universidade Estácio São Luís**. O propósito do portal é atuar como um hub central de informação, integração e tecnologia, agregando:

- **Notícias e Artigos:** Divulgação de conteúdos de TI, tutoriais e comunicados acadêmicos com suporte a categorização.
- **Laboratório de Transformação Digital (LTD):** Showcase de projetos práticos desenvolvidos pelos alunos e iniciativas de extensão.
- **Eventos Comunitários:** Gestão e divulgação de hackathons, meetups, workshops e palestras.
- **Corpo Docente / Educadores:** Apresentação da coordenação e professores do curso.
- **PodPink:** Podcast e canal focado no protagonismo e incentivo da presença feminina na tecnologia, integrado à API do YouTube.
- **Painel Administrativo (Backoffice):** Gestão completa de conteúdo e usuários através do Filament PHP v4.

---

## 2. Stack Tecnológica e Ferramental

```
┌─────────────────────────────────────────────────────────────┐
│                       NERDHUB WEB                           │
├──────────────────────────────┬──────────────────────────────┤
│ BACKEND                      │ FRONTEND                     │
│ • PHP ^8.2                   │ • Blade Templates (Laravel)  │
│ • Laravel Framework ^12.0    │ • TailwindCSS ^3.1.0         │
│ • Filament Admin ^4.0        │ • AlpineJS ^3.4.2            │
│ • SQLite (Dev) / MySQL-ready │ • Vite ^7.0.7                │
│ • Pest PHP ^4.1 (Testes)     │ • Axios ^1.11.0              │
│ • Laravel Pint (Code Style)  │ • Google Fonts (Figtree)     │
│ • Laravel Telescope & Pail   │                              │
└──────────────────────────────┴──────────────────────────────┘
```

### Detalhamento das Tecnologias:

1. **PHP 8.2+ & Laravel 12:** Uso das mais recentes convenções do framework (rotas simplificadas, attributes nativos, casts de modelos em array no PHP, type-hinting moderno).
2. **Filament 4.0:** Adotado como solução moderna de backoffice. No Filament 4, a separação de responsabilidades foi aprimorada com o isolamento de formulários (`Schemas/`) e tabelas (`Tables/`) em classes dedicadas.
3. **Tailwind CSS + AlpineJS:** O frontend dispensa frameworks SPA pesados (React/Vue), adotando uma arquitetura **SSR (Server-Side Rendering)** leve e reativa através do Blade + AlpineJS para interações de interface (menus mobile, modais, tema dark).
4. **Vite 7:** Bundler ultrarrápido configurado via `laravel-vite-plugin`, processando `resources/css/app.css` e `resources/js/app.js`.
5. **Pest PHP 4:** Framework de testes moderno, expressivo e intuitivo, baseado em closures e sintaxe fluente.

---

## 3. Arquitetura de Diretórios

```
nerdhub-web/
├── app/
│   ├── Filament/
│   │   └── Admin/
│   │       ├── Pages/           # Páginas customizadas do Filament
│   │       ├── Resources/       # Recursos CRUD do Painel Admin
│   │       │   ├── Categories/  # (CategoryResource, Pages, Schemas, Tables)
│   │       │   ├── Events/      # (EventResource, Pages, Schemas, Tables)
│   │       │   ├── News/        # (NewsResource, Pages, Schemas, Tables)
│   │       │   ├── Projects/    # (ProjectResource, Pages, Schemas, Tables)
│   │       │   └── Users/       # (UserResource, Pages, Schemas, Tables)
│   │       └── Widgets/         # Widgets do Dashboard administrativo
│   ├── Http/
│   │   ├── Controllers/         # Controladores da aplicação pública e autenticação
│   │   │   ├── Auth/            # Controllers do Laravel Breeze
│   │   │   ├── EducatorController.php
│   │   │   ├── EventController.php
│   │   │   ├── HomeController.php
│   │   │   ├── NewsController.php
│   │   │   ├── PodpinkController.php
│   │   │   ├── ProfileController.php
│   │   │   └── ProjectController.php
│   │   └── Requests/            # Form Requests (validações customizadas)
│   ├── Models/                  # Modelos Eloquent
│   │   ├── Category.php
│   │   ├── Event.php
│   │   ├── News.php
│   │   ├── Project.php
│   │   ├── Role.php
│   │   └── User.php
│   ├── Providers/               # Service Providers (App, Filament/AdminPanel, Telescope)
│   ├── Services/                # Camada de serviços (ex: YoutubeService)
│   └── View/Components/         # Componentes de View Blade orientados a classe
├── config/                      # Arquivos de configuração do Laravel e serviços terceiros
├── database/
│   ├── factories/               # Model factories para testes e seeds
│   ├── migrations/              # Migrations do banco de dados relacional
│   └── seeders/                 # Seeders para popular dados iniciais
├── public/                      # Entrypoint público (index.php, imagens estáticas)
├── resources/
│   ├── css/                     # app.css com diretivas Tailwind
│   ├── js/                      # app.js e bootstrap.js (Axios e AlpineJS)
│   └── views/                   # Templates Blade
│       ├── auth/                # Telas de login/registro/recuperação
│       ├── components/          # Componentes reutilizáveis (layouts, cards, botões)
│       ├── educators/           # Listagem do corpo docente
│       ├── errors/              # Páginas de erro customizadas (401..503)
│       ├── events/              # Listagem e detalhe de eventos
│       ├── layouts/             # Layouts mestres (app.blade.php, guest.blade.php)
│       ├── ltd/                 # Páginas do Laboratório de Transformação Digital
│       ├── news/                # Notícias (listagem com paginação e leitura)
│       ├── profile/             # Gerenciamento de perfil do usuário
│       ├── home.blade.php       # Landing page principal
│       └── podpink.blade.php    # Página do PodPink integrada com YouTube
├── routes/
│   ├── auth.php                 # Rotas de autenticação Breeze
│   ├── console.php              # Comandos de console agendados
│   └── web.php                  # Rotas web públicas e protegidas
├── tests/
│   ├── Feature/                 # Testes de integração/feature (Pest)
│   └── Unit/                    # Testes unitários (Pest)
└── old/                         # Código legado em Twig/HTML (apenas referência histórica)
```

---

## 4. Mapeamento de Rotas e Fluxo de Requisições

| Método HTTP | Rota URI | Nome da Rota (`route()`) | Controller & Action | Descrição |
|:---|:---|:---|:---|:---|
| `GET` | `/` | `home` | `HomeController@index` | Landing page com notícias em destaque e próximos eventos |
| `GET` | `/news` | `news.index` | `NewsController@index` | Listagem paginada de notícias com filtro por categoria |
| `GET` | `/news/{news:slug}` | `news.show` | `NewsController@show` | Leitura individual de notícia com busca por `slug` |
| `GET` | `/events` | `events.index` | `EventController@index` | Listagem dividida entre próximos eventos e eventos passados |
| `GET` | `/events/{event:slug}`| `events.show` | `EventController@show` | Detalhes completos do evento com link para inscrição |
| `GET` | `/ltd` | `ltd` | `ProjectController@index` | Apresentação do LTD, coordenação e grid de projetos |
| `GET` | `/ltd/{project}` | `ltd.show` | `ProjectController@show` | Detalhes do projeto do laboratório |
| `GET` | `/educadores` | `educators.index` | `EducatorController@index` | Listagem da coordenação e docentes com cargo e bio |
| `GET` | `/podpink` | `podpink` | `PodpinkController@index` | Página institucional do PodPink + 4 últimos vídeos do canal |
| `GET` | `/dashboard` | `dashboard` | Inline Closure (`auth, verified`) | Dashboard simples do usuário |
| `GET/PATCH/DELETE` | `/profile` | `profile.*` | `ProfileController` | Gerenciamento de perfil e exclusão de conta |
| `GET/POST` | `/admin/*` | `filament.admin.*` | Filament Admin Panel | Painel administrativo completo |
| `GET/POST` | `/login`, `/register`, etc. | `login`, `register` | `Auth\*Controllers` | Fluxos de autenticação do Breeze |

---

## 5. Modelagem de Dados e Relacionamentos

```
      ┌──────────────┐
      │   Category   │
      └──────┬───────┘
             │ 1
             │
             │ N
      ┌──────┴───────┐             N ┌──────────────┐
      │     News     ├───────────────┤     User     │
      └──────────────┘ autor (FK)    └──┬─────────┬─┘
                                        │ N       │ N
                                        │         │
                           ┌────────────┴──┐   ┌──┴────────────┐
                           │ role_user (N) │   │project_user(N)│
                           └────┬──────────┘   └──┬────────────┘
                                │ N               │ N
                         ┌──────┴───────┐  ┌──────┴────────┐
                         │     Role     │  │    Project    │
                         └──────────────┘  └───────────────┘
```

### Modelos Detalhados:

1. **`User` (`users` table):**
   - Atributos: `id`, `name`, `last_name`, `email`, `password`, `bio`, `position`, `avatar`, `email_verified_at`, `remember_token`, `timestamps`.
   - Implementa `FilamentUser` (`canAccessPanel` retorna `true`).
   - Relações: `roles()` (`BelongsToMany`), `projects()` (`BelongsToMany`).

2. **`Role` (`roles` table) & `role_user`:**
   - Atributos: `id`, `name`, `description`, `timestamps`.
   - Utilizado para categorizar usuários especiais (ex: `Educador`, `Admin`).

3. **`Category` (`categories` table):**
   - Atributos: `id`, `name`, `slug`, `timestamps`.
   - Relações: `news()` (`HasMany`).

4. **`News` (`news` table):**
   - Atributos: `id`, `titulo`, `slug`, `conteudo`, `imagem_url`, `autor` (FK `users.id`), `category_id` (FK `categories.id`), `timestamps`.
   - Relações: `author()` (`BelongsTo` User via foreign key `autor`), `category()` (`BelongsTo` Category).
   - Accessors: `html_content` e `excerpt` (gera resumo com limite de 150 caracteres e `strip_tags`).

5. **`Project` (`projects` table):**
   - Atributos: `id`, `name`, `description`, `client_type`, `client_name`, `start_date`, `status`, `progress`, `image`, `technologies` (JSON), `gallery` (JSON), `documents` (JSON), `timestamps`.
   - Relações: `users()` (`BelongsToMany`).

6. **`Event` (`events` table):**
   - Atributos: `id`, `title`, `slug`, `description`, `start_time` (datetime), `end_time` (datetime), `location`, `banner_image`, `registration_link`, `timestamps`.

---

## 6. Painel Administrativo Filament v4

O Filament 4 no projeto está configurado via `AdminPanelProvider` em `/admin`:

- **Identidade Visual:** Cor primária `Color::Indigo`, logo e favicon em `images/nerdhub-logo.png`.
- **Descoberta Automática:** Recursos em `app/Filament/Admin/Resources`, páginas em `Pages` e widgets em `Widgets`.
- **Padrão Arquitetural Filament v4:**
  - Cada recurso possui seu arquivo principal `Resource.php` que delega a construção visual:
    - `form(Schema $schema): Schema` → aponta para `Schemas/<Model>Form::configure($schema)`
    - `table(Table $table): Table` → aponta para `Tables/<Model>Table::configure($table)`
    - `Pages/` → gerencia `ListRecords`, `CreateRecord`, `EditRecord`.
  - Esse padrão desacopla as definições de formulário e listagem, mantendo os arquivos limpos e reutilizáveis.

---

## 7. Frontend, Design System e UI/UX

### Design System & Cores da Marca:
Definido em `tailwind.config.js`:
- **`brand-blue`**: `#00538A` (azul institucional Estácio/NerdHub)
- **`brand-green`**: `#1AFEAB` (verde neon tech para realces e destaques)
- **Dark Mode**: Configurado com `'class'`, persistido via `localStorage` com chave `color-theme` e fallback para detecção de preferência do sistema operacional (`prefers-color-scheme`).

### Tipografia:
- Fonte base sans: **Figtree** (Google Fonts).
- Fontes secundárias utilizadas pontualmente: **Poppins** e **Pixelify Sans** (no footer).

### Componentes Blade Chave:
- `<x-app-layout>`: Layout mestre contendo navbar superior, container flexível, script de dark mode e footer.
- `<x-nerdhub.card-news>`: Card com imagem, título, resumo formatado e botão "Leia Mais".
- `<x-project-card>`: Card de projeto com badges de tecnologias, barra de progresso e status.
- `<x-youtube.video-list>` e `<x-youtube.video-card>`: Listagem responsiva com thumbnails dinâmicos do YouTube.

---

## 8. Integrações Externas e Serviços

### `YoutubeService` (`app/Services/YoutubeService.php`):
- Consome a **Google YouTube Data API v3** usando o cliente HTTP do Laravel (`Http::get`).
- **Resiliência a Falhas:** Caso `YOUTUBE_API_KEY` ou `YOUTUBE_CHANNEL_ID` não estejam definidos no ambiente (ex: desenvolvimento local novo), o serviço loga um aviso (`Log::warning`) e retorna um array vazio `[]` de forma graciosa sem quebrar a renderização da página (`podpink.blade.php`).
- **Cache Inteligente:** Utiliza `Cache::remember` por 12 horas (43.200 segundos) para armazenar:
  1. As informações do canal e id da playlist de uploads (`youtube_podpink_info_channel`).
  2. A lista com os últimos vídeos (`youtube_podpink_latest_videos_{maxResults}`).
  Isso previne o esgotamento da cota diária gratuita da Google Cloud.

---

## 9. Convenções de Código e Oportunidades de Melhoria

### 1. Inconsistência de Nomenclatura no Model News (Português vs Inglês)
- **Observação:** O Model `News` utiliza campos em português na migration e model (`titulo`, `slug`, `conteudo`, `imagem_url`, `autor`), enquanto `Project` e `Event` utilizam inglês (`name`/`title`, `description`, `image`, etc.).
- **Impacto:** Não impede o funcionamento, mas exige atenção dos desenvolvedores ao transitar entre os modelos.
- **Recomendação:** Manter como está para não quebrar dados já existentes, ou criar accessors/aliases consistentes caso haja refatoração futura.

### 2. Aninhamento de `<x-nav-link>` no `navigation.blade.php`
- **Observação:** Em `resources/views/layouts/navigation.blade.php` (linhas 22-27), o link do `podpink` foi colocado dentro da tag do link `ltd`:
  ```blade
  <x-nav-link :href="route('ltd')" :active="request()->routeIs('ltd')">
      {{ __('LTD') }}
      <x-nav-link :href="route('podpink')" :active="request()->routeIs('podpink')">
          {{ __('PodPink') }}
      </x-nav-link>
  </x-nav-link>
  ```
- **Impacto:** Gera HTML inválido (`<a>` dentro de `<a>`) e pode causar problemas de clique e estilização na barra de navegação.
- **Recomendação:** Desaninhar as tags, deixando cada link como irmão direto.

### 3. Links do Menu Mobile Incompletos
- **Observação:** No menu responsivo de `navigation.blade.php`, os links para `Notícias` (`route('news.index')`) e `LTD` (`route('ltd')`) não foram incluídos.
- **Recomendação:** Incluir os `<x-responsive-nav-link>` faltantes para paridade com a versão desktop.

### 4. Controle de Acesso no Filament Admin Panel
- **Observação:** Em `app/Models/User.php`, o método `canAccessPanel(Panel $panel): bool` retorna `true` incondicionalmente para qualquer usuário logado.
- **Impacto:** Qualquer usuário registrado pela tela de cadastro público (`/register`) consegue acessar `/admin`.
- **Recomendação:** Condicionar o acesso a uma role ou flag de admin (ex: `$this->roles()->where('name', 'Admin')->exists()`).

---

## 10. Guia Prático para Novos Desenvolvedores (Onboarding)

### Como rodar o projeto localmente:
1. Clonar o repositório.
2. Executar `composer setup` (instala vendors PHP, gera `.env`, roda `key:generate`, executa `migrate` e compila os assets via `npm run build`).
3. Para rodar em desenvolvimento integrado com Hot Reload e Queue Worker:
   ```bash
   composer dev
   ```
4. Para rodar a suite de testes automatizados com Pest:
   ```bash
   composer test
   ```
5. Para popular dados de teste (usuários, notícias, projetos, educadores e eventos):
   ```bash
   php artisan db:seed
   ```
