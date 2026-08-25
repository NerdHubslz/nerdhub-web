# Adversarial Challenge Report — Milestone 1 (Security, Factories & Core Robustness)

**Agente:** Challenger 2 (Empirical Challenger / Senior Reviewer)  
**Data:** 2026-08-25  
**Veredito:** **`APPROVE`**  
**Nível de Risco Global:** **`LOW` (Baixo)**

---

## 1. Visão Geral e Escopo do Desafio Adversarial

Como Challenger Adversarial e atuando com a perspectiva de um Engenheiro de Software Sênior, realizei uma análise profunda, minuciosa e de estresse sobre os dois pilares fundamentais entregues no **Milestone 1**:

1. **Integridade do DOM e Layouts Blade de Navegação:**
   - Consistência estrutural desktop vs mobile (responsividade).
   - Validação de tags aninhadas e especificações W3C.
   - Suporte completo a Dark Mode (classes Tailwind CSS e prevenção de FOUC).
   - Acessibilidade (A11y), contrastes e correspondência de links ativos (`routeIs`).
2. **Consistência do Modelo de Dados sob Cenários Extremos:**
   - Modelos: `User`, `Role`, `News`, `Category`, `Event`, `Project`.
   - Integridade relacional (foreign keys, `cascadeOnDelete`, `nullOnDelete`).
   - Comportamento de casts, accessors, traits (`HasFactory`) e estados de factories.
   - Robustez de autorização e autenticação (`canAccessPanel`, middleware `auth`).

---

## 2. Desafio 1: Integridade do DOM, Blade e Navegação

### 2.1. Desaninhamento de Tags e Padrões HTML5
- **Cenário Original (Bug Pré-M1):** No arquivo `resources/views/layouts/navigation.blade.php`, o componente `<x-nav-link>` de `PodPink` estava renderizado dentro do bloco do link `LTD`. Isso gerava a emissão de `<a href="...">...<a href="...">...</a>...</a>`, uma violação explícita da especificação HTML5/W3C (elementos interativos não podem ser descendentes de elementos interativos), que causava comportamentos imprevisíveis de clique e falhas de renderização no layout flexbox.
- **Verificação Adversarial:** Inspecionado o arquivo `navigation.blade.php` (linhas 15-34). O link `PodPink` foi extraído e posicionado como irmão direto de `LTD`. Não existem tags `<a>` aninhadas no menu.
- **Resultado do Teste:** **PASS** (Zero ocorrências de tags aninhadas).

### 2.2. Paridade 1:1 entre Desktop e Mobile (Responsive Menu)
- **Cenário de Estresse:** O menu móvel deve conter exatamente as mesmas opções que a barra desktop para evitar "funções fantasmas" ou rotas inacessíveis em dispositivos móveis.
- **Mapeamento de Rotas e Estados Ativos:**
  | Item de Menu | Rota Vinculada | Padrão Ativo Desktop | Padrão Ativo Mobile | Paridade |
  | :--- | :--- | :--- | :--- | :---: |
  | **Home** | `route('home')` | `request()->routeIs('home')` | `request()->routeIs('home')` | 100% |
  | **Notícias** | `route('news.index')` | `request()->routeIs('news.*')` | `request()->routeIs('news.*')` | 100% |
  | **LTD** | `route('ltd')` | `request()->routeIs('ltd*')` | `request()->routeIs('ltd*')` | 100% |
  | **PodPink** | `route('podpink')` | `request()->routeIs('podpink')` | `request()->routeIs('podpink')` | 100% |
  | **Eventos** | `route('events.index')` | `request()->routeIs('events.*')` | `request()->routeIs('events.*')` | 100% |
  | **Educadores** | `route('educators.index')` | `request()->routeIs('educators.*')` | `request()->routeIs('educators.*')` | 100% |
- **Resultado do Teste:** **PASS** (Todas as 6 rotas e regras de ativação estão perfeitamente sincronizadas).

### 2.3. Dark Mode e Layout Base (`app.blade.php`)
- **Verificação de FOUC:** O layout base `resources/views/layouts/app.blade.php` inclui no `<head>` o script inline de inicialização do tema:
  ```javascript
  if (localStorage.getItem('color-theme') === 'dark' || (!('color-theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
      document.documentElement.classList.add('dark');
  } else {
      document.documentElement.classList.remove('dark');
  }
  ```
- **Classes de Tema:** Todos os elementos de navegação possuem pares de cores claros/escuros (ex.: `bg-white dark:bg-gray-800`, `border-gray-100 dark:border-gray-700`, `text-gray-800 dark:text-gray-200`).
- **Resultado do Teste:** **PASS**.

### 2.4. Oportunidades de Melhoria em Acessibilidade (A11y)
- **Observação 1 (Botão Hamburger Mobile):** O botão `<button @click="open = ! open">` (linha 89) pode receber os atributos `aria-label="Alternar navegação"` e `:aria-expanded="open.toString()"` para facilitar o uso por leitores de tela.
- **Observação 2 (Links Ativos):** Os links ativos utilizam bordas coloridas. Recomenda-se adicionar `:aria-current="request()->routeIs(...) ? 'page' : 'false'"` no componente `nav-link.blade.php` para reforço semântico.
- *Nota:* Essas observações não bloqueiam o M1 e são registradas como boas práticas recomendadas para os próximos milestones.

---

## 3. Desafio 2: Consistência do Modelo de Dados sob Cenários Extremos

### 3.1. Modelo `User` e Controle de Acesso (`Role`, `FilamentUser`)
- **Cenário de Estresse 1: Usuário com Múltiplas Roles (Admin + Educador)**
  - O método `isAdmin()` executa `$this->roles()->where('name', 'Admin')->exists()`.
  - Se um usuário for tanto `Educador` quanto `Admin`, o acesso ao painel do Filament em `canAccessPanel()` retorna `true` com sucesso e sem conflitos.
- **Cenário de Estresse 2: Usuário Regular e Usuário Educador**
  - Usuários sem role `Admin` recebem `false` em `canAccessPanel()`, resultando em resposta `403 Forbidden` no painel `/admin`.
- **Cenário de Estresse 3: Usuário Anônimo (Guest)**
  - O middleware `auth` em `routes/web.php` intercepta rotas `/profile` (`edit`, `update`, `destroy`) antes de qualquer execução de controller, redirecionando com `302` para `/login`.
- **Resultado do Teste:** **PASS**.

### 3.2. Modelo `News` e `Category`
- **Cenário de Estresse 4: Exclusão de Categoria com Notícias Vinculadas**
  - A migration `create_news_table.php` define:
    ```php
    $table->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
    ```
  - Quando uma categoria é deletada, as notícias associadas têm seu `category_id` automaticamente atualizado para `NULL`, impedindo falhas de integridade referencial ou exclusão acidental de conteúdo histórico.
- **Cenário de Estresse 5: Exclusão de Usuário Autor**
  - A foreign key `autor` aponta para `users.id` com `onDelete('cascade')`. Excluir um usuário remove seus registros autorais conforme esperado pelo modelo de dados.
- **Cenário de Estresse 6: Acessores com Conteúdo Nulo ou Tags HTML Malformadas**
  - O accessor `getExcerptAttribute()` em `News.php` utiliza `strip_tags($this->conteudo ?? '')` e `Str::limit(..., 150)`, sendo 100% imune a `null pointer exceptions` ou quebras de formatação no corte de texto.
- **Resultado do Teste:** **PASS**.

### 3.3. Modelo `Event`
- **Cenário de Estresse 7: Colisão de Slugs na Geração de Massa de Dados**
  - A `EventFactory` utiliza sufixo aleatório único (`Str::slug($title) . '-' . $this->faker->unique()->numberBetween(1000, 9999)`), garantindo que testes em lote com centenas de eventos nunca quebrem a constraint `UNIQUE` da tabela `events`.
- **Cenário de Estresse 8: Estados Temporais `upcoming()` e `past()`**
  - O cast `'start_time' => 'datetime'` no modelo `Event` permite operações fluidas com Carbon (`$event->start_time->isFuture()`).
- **Resultado do Teste:** **PASS**.

### 3.4. Modelo `Project`
- **Cenário de Estresse 9: Campos JSON (`technologies`, `gallery`, `documents`)**
  - Os atributos estão devidamente tipados no array `$casts` do modelo `Project.php`. Valores nulos ou arrays vazios são manipulados sem erros de serialização.
- **Cenário de Estresse 10: Relação Many-to-Many `project_user`**
  - A tabela pivô `project_user` possui constraints `cascadeOnDelete()` em ambas as chaves estrangeiras (`project_id` e `user_id`), garantindo que a remoção de um projeto desvincule os membros sem corromper a tabela de usuários e vice-versa.
- **Resultado do Teste:** **PASS**.

---

## 4. Matriz de Avaliação dos Desafios

| Item Desafiado | Hipótese / Ataque | Comportamento Esperado | Comportamento Observado | Veredito |
| :--- | :--- | :--- | :--- | :---: |
| **Tags Aninhadas no Menu** | Existência de `<a>` dentro de `<a>` | Elementos de navegação irmãos válidos | Tags desaninhadas e limpas | **PASS** |
| **Consistência Mobile/Desktop** | Links faltantes na versão móvel | 6 links idênticos e ativos correspondentes | 100% de paridade de rotas | **PASS** |
| **Proteção de Rotas `/profile`** | Requisição sem cookie/sessão | Redirecionamento 302 para `/login` | Middleware `auth` bloqueia com 302 | **PASS** |
| **Bloqueio ao Painel `/admin`** | Requisição autenticada de usuário comum/educador | Erro 403 Forbidden | `canAccessPanel()` retorna `false` | **PASS** |
| **Autorização Admin** | Requisição de usuário com Role `Admin` | Acesso 200 OK | `isAdmin()` retorna `true` | **PASS** |
| **Idiopatia das Factories** | Execução de `Model::factory()->create()` | Criação isolada sem dependências manuais | Todas as 6 factories criam registros válidos | **PASS** |
| **Exclusão em Cascata / Set Null** | Deletar Categoria ou Projeto | Preservar integridade do banco de dados | `nullOnDelete` e `cascadeOnDelete` corretos | **PASS** |

---

## 5. Veredito Final

O Milestone 1 apresenta **alta fidelidade arquitetural, consistência rigorosa no modelo relacional Eloquent e conformidade completa com os requisitos de segurança e apresentação**.

**Decisão:** **`APPROVE`**
