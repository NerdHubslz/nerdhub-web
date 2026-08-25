# Relatório de Análise Técnica: Porting Institucional e Limpeza de Código (M2)

**Autor:** Explorer M2 (Senior Architect & Legacy Porting Specialist)  
**Data:** 25 de Agosto de 2026  
**Escopo:** Páginas Institucionais (`/atletica`, `/sobre`), Limpeza de Views Órfãs, Menu/Rodapé e Suíte de Testes Feature.

---

## 1. Fala, Dev! Visão Geral e Contexto do Desafio

Fala dev! Bem-vindo à análise técnica do nosso Milestone 2. Vamos bater um papo de sênior para júnior para você entender com clareza o que estamos construindo e por que cada decisão foi tomada dessa forma.

No projeto antigo do NerdHub (que usava templates Twig legados em `old/`), existiam duas páginas institucionais muito queridas pela comunidade acadêmica:
1. **Atlética Chronos (`old/atletica.html.twig`)**: A página oficial da atlética estudantil do curso de Ciência da Computação da Estácio São Luís, apresentando o propósito esportivo e os membros da diretoria.
2. **Sobre o NerdHub (`old/sobre.html.twig`)**: A história da criação da plataforma, nossa missão acadêmica e a apresentação dos desenvolvedores fundadores (Bruno, Filipe, Jhenefer, Gabriel e Nicacio).

Nosso objetivo agora é portar essas duas páginas para a arquitetura moderna do Laravel 12, integrando Blade, Tailwind CSS com suporte a Dark Mode nativo (`dark:`), criando os Controllers dedicados, ligando as rotas no menu de navegação e rodapé, limpando arquivos órfãos obsoletos que ficaram para trás e blindando tudo com testes automatizados em Pest/PHPUnit.

---

## 2. Anatomia dos Arquivos Legados vs. Nova Arquitetura

Vamos dissecar o que encontramos nos arquivos legados e como vamos traduzi-los:

### 2.1. Atlética Chronos (`old/atletica.html.twig`)
- **Seção Hero / Identidade:**
  - **Logo:** `images/logos/atletica.png` (já disponível no diretório `public/images/logos/atletica.png`).
  - **Título:** "Nossa Atlética Chronos".
  - **Texto Institucional:** 
    > *"Bem-vindo à página da nossa atlética! Aqui, promovemos a integração, o espírito esportivo e uma vida saudável para todos os estudantes do curso de Ciência da Computação. Junte-se a nós e faça parte dessa família!"*
- **Seção Membros da Diretoria:**
  - Título: "Nossos Membros".
  - Cards individuais contendo: Foto do membro, Nome, Cargo/Função e link para rede social (Instagram).
  - Estado vazio com mensagem amigável: *"Nenhum membro da atlética foi cadastrado ainda."*
  - Fotos mapeadas no repositório em `public/images/membros_atletica/`:
    - `alynne.jpeg`, `chagas.jpeg`, `cibelle.jpeg`, `crisler.jpeg`, `gabriel.jpeg`, `joao-lucas.jpeg`, `kathe.jpeg`, `moises.jpeg`, `thiago.jpeg`.
- **Evolução Arquitetural no Laravel:**
  - Criaremos `app/Http/Controllers/AtleticaController.php`.
  - O controller fará uma consulta dinâmica no banco de dados através da relação Eloquent `User::whereHas('roles', fn($q) => $q->where('name', 'Atletica'))->paginate(9)` (ou `Role` 'Atletica' / 'Membro da Atlética'), passando a lista paginada `$members` para a view `atletica`.
  - Se ainda não houver membros no banco, a view exibirá um estado vazio acolhedor ou os membros institucionais de demonstração com fallback gracioso.

### 2.2. Sobre o NerdHub (`old/sobre.html.twig`)
- **Seção Missão:**
  - Título: "Nossa Missão"
  - Texto:
    > *"Nossa missão é criar uma plataforma centralizada e colaborativa para os estudantes de Ciência da Computação da Estácio São Luís. O NerdHub nasceu da necessidade de um espaço unificado para compartilhar conhecimento, organizar materiais de estudo, divulgar eventos e fortalecer a comunidade acadêmica do nosso curso."*
- **Seção O Projeto:**
  - Título: "O Projeto"
  - Texto:
    > *"Este site é um projeto acadêmico desenvolvido como parte da curricular do curso. Ele representa a aplicação prática de conceitos de desenvolvimento web, design de interfaces e gestão de projetos, utilizando tecnologias modernas como HTML, CSS com TailwindCSS e JavaScript."*
  - Imagem de Destaque: `images/sobre/Design sem nome (3).png` (já disponível em `public/images/sobre/Design sem nome (3).png`).
- **Seção Nossos Desenvolvedores:**
  - Título: "Nossos Desenvolvedores"
  - 5 Cards com links e cargos:
    1. **Bruno**:
       - Foto: `images/sobre/bruno.jpg`
       - Funções: "Back-End Dev.", "Suporte Back + Front"
       - Redes: Instagram (`https://www.instagram.com/bruno_phf/`), GitHub (`https://github.com/BrunoPinheirofe`), LinkedIn (`https://www.linkedin.com/in/brunopinheirofe/`)
    2. **Filipe**:
       - Foto: `images/sobre/filipe.jpg`
       - Funções: "UI/UX Design", "Front-End Dev."
       - Redes: Instagram (`https://www.instagram.com/filipenevesz/`), GitHub (`https://github.com/filipenevesz`)
    3. **Jhenefer**:
       - Foto: `images/sobre/jheny.jpg`
       - Funções: "Back-End Dev.", "Suporte Back + Front"
       - Redes: Instagram (`https://www.instagram.com/jhenefersilvaamorim/`), GitHub (`https://github.com/jhnefer`), LinkedIn (`https://www.linkedin.com/in/jhenefer-silva-amorim-7212171a8/`)
    4. **Gabriel**:
       - Foto: `images/sobre/biel.jpg`
       - Funções: "Back-End Dev."
       - Redes: Instagram (`https://www.instagram.com/6abrie_l/`), GitHub (`https://github.com/6abrieljv`)
    5. **Nicacio**:
       - Foto: `images/sobre/nicacio.jpg`
       - Funções: "UI/UX Design", "Front-End Dev."
       - Redes: Instagram (`https://www.instagram.com/daviniccacio/`), GitHub (`https://github.com/daviniccacio`)
- **Evolução Arquitetural no Laravel:**
  - Criaremos `app/Http/Controllers/AboutController.php`.
  - O controller fornecerá os dados estruturados dos desenvolvedores ou renderizará diretamente a view `about.blade.php` com o layout padronizado `<x-app-layout>`, ícones SVG inline otimizados (sem dependência de bibliotecas pesadas externas como `ion-icon`) e classes Tailwind dark mode completas.

---

## 3. Design dos Controladores (Controllers)

### 3.1. `app/Http/Controllers/AtleticaController.php`
Seguindo o padrão de injeção de dependência e consultas limpas do Laravel:

```php
<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AtleticaController extends Controller
{
    /**
     * Exibe a página institucional da Atlética Chronos.
     */
    public function index(): View
    {
        $members = User::whereHas('roles', function ($query) {
            $query->where('name', 'Atletica')
                  ->orWhere('name', 'Membro da Atlética')
                  ->orWhere('name', 'Diretoria Atlética');
        })->paginate(9);

        return view('atletica', compact('members'));
    }
}
```

### 3.2. `app/Http/Controllers/AboutController.php`

```php
<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class AboutController extends Controller
{
    /**
     * Exibe a página Sobre Nós do NerdHub.
     */
    public function index(): View
    {
        $developers = [
            [
                'name' => 'Bruno',
                'roles' => ['Back-End Dev.', 'Suporte Back + Front'],
                'photo' => 'images/sobre/bruno.jpg',
                'instagram' => 'https://www.instagram.com/bruno_phf/',
                'github' => 'https://github.com/BrunoPinheirofe',
                'linkedin' => 'https://www.linkedin.com/in/brunopinheirofe/',
            ],
            [
                'name' => 'Filipe',
                'roles' => ['UI/UX Design', 'Front-End Dev.'],
                'photo' => 'images/sobre/filipe.jpg',
                'instagram' => 'https://www.instagram.com/filipenevesz/',
                'github' => 'https://github.com/filipenevesz',
                'linkedin' => null,
            ],
            [
                'name' => 'Jhenefer',
                'roles' => ['Back-End Dev.', 'Suporte Back + Front'],
                'photo' => 'images/sobre/jheny.jpg',
                'instagram' => 'https://www.instagram.com/jhenefersilvaamorim/',
                'github' => 'https://github.com/jhnefer',
                'linkedin' => 'https://www.linkedin.com/in/jhenefer-silva-amorim-7212171a8/',
            ],
            [
                'name' => 'Gabriel',
                'roles' => ['Back-End Dev.'],
                'photo' => 'images/sobre/biel.jpg',
                'instagram' => 'https://www.instagram.com/6abrie_l/',
                'github' => 'https://github.com/6abrieljv',
                'linkedin' => null,
            ],
            [
                'name' => 'Nicacio',
                'roles' => ['UI/UX Design', 'Front-End Dev.'],
                'photo' => 'images/sobre/nicacio.jpg',
                'instagram' => 'https://www.instagram.com/daviniccacio/',
                'github' => 'https://github.com/daviniccacio',
                'linkedin' => null,
            ],
        ];

        return view('about', compact('developers'));
    }
}
```

*Nota para o júnior:* Ao estruturar `$developers` no controller ou passá-lo para a view, mantemos a view enxuta, desacoplada e facilitamos a testabilidade no PHPUnit/Pest.

---

## 4. Design das Novas Views Blade

### 4.1. `resources/views/atletica.blade.php`
- Layout envelopado com `<x-app-layout>`.
- **Hero Card Principal:**
  - Fundo com vidro/card moderno: `bg-white dark:bg-gray-800 rounded-3xl shadow-xl border border-gray-100 dark:border-gray-700 p-8`.
  - Imagem do logo da Atlética com suporte a dark mode e efeitos hover suaves.
  - Título com destaque de borda e cores da marca: `border-brand-blue dark:border-brand-green`.
  - Texto explicativo com excelente tipografia legível (`leading-relaxed text-gray-600 dark:text-gray-300`).
- **Seção Nossos Membros:**
  - Grid responsivo: `grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-8`.
  - Cards de membros com foto circular (`w-36 h-36 rounded-full object-cover`), borda iluminada pela cor da marca e efeitos hover `hover:-translate-y-2 hover:shadow-2xl transition-all duration-300`.
  - Exibição de Nome e Cargo (`$member->position ?? $member->cargo`).
  - Botão/Ícone de Instagram em SVG com transição de cor acessível.
  - Estado vazio (`@forelse ... @empty`) exibindo ilustração ou aviso amigável caso não haja membros cadastrados no momento.
  - Links de paginação (`{{ $members->links() }}`).

### 4.2. `resources/views/about.blade.php`
- Layout envelopado com `<x-app-layout>`.
- **Header Principal:**
  - Título "Sobre o NerdHub" com gradiente e sublinhado temático (`border-b-4 border-brand-green pb-2`).
- **Grid de Duas Colunas (Missão e Projeto vs Imagem):**
  - Coluna 1:
    - Card "Nossa Missão": Ícone de alvo/foguete, texto institucional formatado com contraste adequado em modo claro e escuro.
    - Card "O Projeto": Ícone de código/arquitetura, detalhamento das tecnologias utilizadas (Laravel, Tailwind CSS, Alpine.js).
  - Coluna 2:
    - Imagem do campus/equipe (`asset('images/sobre/Design sem nome (3).png')`) com cantos arredondados (`rounded-3xl shadow-xl border border-gray-100 dark:border-gray-700`).
- **Seção Nossos Desenvolvedores:**
  - Título central "Nossos Desenvolvedores".
  - Grid flexível (`flex flex-wrap justify-center gap-6 sm:gap-8`).
  - Cards com design premium:
    - Borda `border-2 border-brand-green` na foto redonda.
    - Ícones SVG para Instagram, GitHub e LinkedIn com links `target="_blank" rel="noopener noreferrer"`.
    - Badges modernas para os cargos (ex: "Back-End Dev.", "UI/UX Design", "Front-End Dev.").

---

## 5. Rotas, Navegação e Rodapé

### 5.1. Registro em `routes/web.php`
Adicionar as importações e rotas:

```php
use App\Http\Controllers\AtleticaController;
use App\Http\Controllers\AboutController;

// Páginas Institucionais
Route::get('/atletica', [AtleticaController::class, 'index'])->name('atletica');
Route::get('/sobre', [AboutController::class, 'index'])->name('about');
```

### 5.2. Menu de Navegação (`resources/views/layouts/navigation.blade.php`)
Adicionar os links no menu desktop e no menu responsivo mobile:

```blade
{{-- Desktop Menu --}}
<x-nav-link :href="route('atletica')" :active="request()->routeIs('atletica')">
    {{ __('Atlética') }}
</x-nav-link>
<x-nav-link :href="route('about')" :active="request()->routeIs('about')">
    {{ __('Sobre') }}
</x-nav-link>

{{-- Mobile Menu --}}
<x-responsive-nav-link :href="route('atletica')" :active="request()->routeIs('atletica')">
    {{ __('Atlética') }}
</x-responsive-nav-link>
<x-responsive-nav-link :href="route('about')" :active="request()->routeIs('about')">
    {{ __('Sobre') }}
</x-responsive-nav-link>
```

### 5.3. Rodapé (`resources/views/components/nerdhub/footer.blade.php`)
Atualizar os links institucionais no rodapé para apontar para `route('atletica')` e `route('about')`, enriquecendo a navegação do usuário e garantindo 100% de consistência.

---

## 6. Auditoria e Limpeza das Views Órfãs

### 6.1. Diagnóstico
Durante a auditoria estática do repositório, identificamos a existência de dois arquivos na raiz de `resources/views/`:
1. `resources/views/news.blade.php` (37 linhas)
2. `resources/views/news-show.blade.php` (19 linhas)

### 6.2. Análise de Risco e Segurança
- O `NewsController` do projeto utiliza estritamente o subdiretório `news/`:
  - `view('news.index', ...)` -> mapeia para `resources/views/news/index.blade.php`
  - `view('news.show', ...)` -> mapeia para `resources/views/news/show.blade.php`
- Rodamos um scan global (`grep_search`) em todo o código-fonte e confirmamos que **nenhum controller, componente ou rota** referencia `news.blade.php` ou `news-show.blade.php`.
- **Conclusão:** Esses arquivos são sobras de refatorações iniciais antigas e devem ser excluídos (`rm resources/views/news.blade.php resources/views/news-show.blade.php`) sem qualquer impacto colateral.

---

## 7. Estratégia de Testes (`tests/Feature/InstitutionalPagesTest.php`)

Para atender às diretrizes do `TEST_INFRA.md` (Tiers 1, 2 e 3) e garantir alta cobertura e robustez, projetamos a seguinte suíte de testes em Pest / PHPUnit:

### 7.1. Casos de Teste Projetados

1. **Sanity Check (Tier 1):**
   - `test_atletica_page_can_be_rendered()`: `GET /atletica` retorna status HTTP 200 e carrega o título "Atlética Chronos".
   - `test_about_page_can_be_rendered()`: `GET /sobre` retorna status HTTP 200 e carrega o título "Sobre o NerdHub".
   - `test_named_routes_resolve_correctly()`: `route('atletica')` e `route('about')` geram as URLs corretas.

2. **Core Journeys & Content Validation (Tier 2):**
   - `test_about_page_displays_mission_and_project_sections()`: Valida a presença dos textos da Missão e do Projeto Acadêmico.
   - `test_about_page_displays_all_developers()`: Valida que Bruno, Filipe, Jhenefer, Gabriel e Nicacio estão listados com seus respectivos links e funções.
   - `test_atletica_page_displays_empty_state_when_no_members_exist()`: Valida que a mensagem de estado vazio é exibida com elegância quando não há registros no banco.
   - `test_atletica_page_displays_registered_members()`: Cria um usuário com a role "Atletica" e valida que seu nome, cargo e foto aparecem no grid de membros.

3. **Cross-Feature & Defensivo (Tier 3):**
   - `test_institutional_links_are_present_in_navigation_menu()`: Valida que a barra de navegação principal contém links clicáveis para `/atletica` e `/sobre`.
   - `test_institutional_pages_have_no_nested_anchors()`: Garante que o HTML renderizado não possui tags `<a>` aninhadas de forma inválida.
   - `test_institutional_pages_support_dark_mode_classes()`: Garante que as classes Tailwind `dark:` estão presentes nos containers principais.

---

## 8. Resumo para o Implementer

| Ação | Arquivo | Descrição |
|------|---------|-----------|
| **CRIAR** | `app/Http/Controllers/AtleticaController.php` | Controller com método `index()` consultando membros com role `Atletica`. |
| **CRIAR** | `app/Http/Controllers/AboutController.php` | Controller com método `index()` fornecendo dados da equipe e projeto. |
| **CRIAR** | `resources/views/atletica.blade.php` | View Blade moderna com hero card, grid de membros, links de redes e dark mode. |
| **CRIAR** | `resources/views/about.blade.php` | View Blade moderna com missão, projeto, equipe fundadora e dark mode. |
| **MODIFICAR** | `routes/web.php` | Registrar rotas `/atletica` (`name('atletica')`) e `/sobre` (`name('about')`). |
| **MODIFICAR** | `resources/views/layouts/navigation.blade.php` | Adicionar itens 'Atlética' e 'Sobre' nos menus desktop e mobile. |
| **MODIFICAR** | `resources/views/components/nerdhub/footer.blade.php` | Adicionar links funcionais para `/atletica` e `/sobre`. |
| **DELETAR** | `resources/views/news.blade.php` | Remover view órfã não utilizada. |
| **DELETAR** | `resources/views/news-show.blade.php` | Remover view órfã não utilizada. |
| **CRIAR** | `tests/Feature/InstitutionalPagesTest.php` | Suíte completa com 8+ testes Feature validando rotas, conteúdos e layout. |

---
*Relatório concluído e pronto para implementação no Milestone 2!*
