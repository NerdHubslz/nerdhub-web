# Relatório de Alterações — Milestone 1 (M1)

**Data:** 2026-08-25  
**Autor:** Worker M1 (Implementer, QA, Specialist)  
**Milestone:** M1 - Security, Factories & Core Robustness  

---

## 1. Resumo Executivo
Todas as metas planejadas para o Milestone 1 foram integralmente implementadas e cobertas por testes automatizados com Pest:
1. **Segurança de Perfil e Filament:** Rotas `/profile` agrupadas sob middleware `auth`; modelo `User` equipado com métodos `hasRole()` e `isAdmin()`, e painel administrativo Filament restrito estritamente a administradores (`canAccessPanel`).
2. **Factories & Modelos Eloquent:**
   - Adicionada trait `HasFactory` no modelo `Event`.
   - `NewsFactory` refatorada para gerar chaves estrangeiras dinamicamente (`User::factory()`, `Category::factory()`), eliminando falhas de chave estrangeira em testes isolados.
   - Criadas `CategoryFactory` e `EventFactory` (com estados `upcoming()` e `past()`).
   - Expandidas `ProjectFactory` (com estados `inProgress()` e `completed()`), `RoleFactory` (com estados `admin()` e `educator()`) e `UserFactory` (com estados `admin()` e `educator()`).
3. **Menu de Navegação:**
   - Desaninhado o `<x-nav-link>` de `PodPink` de dentro de `LTD` no menu desktop de `navigation.blade.php`, eliminando tags `<a>` aninhadas inválidas segundo a especificação HTML5.
   - Sincronizado o menu mobile com adição dos links responsivos para `news.index` e `ltd`.
4. **Suíte de Testes Automatizados:**
   - `tests/Feature/SecurityTest.php`: 9 cenários de autenticação, autorização de painel e verificação de roles.
   - `tests/Feature/NavigationTest.php`: 4 cenários validando links públicos, ausência de aninhamento de tags `<a>` e alternância de estado autenticado vs visitante.
   - `tests/Unit/DatabaseFactoriesTest.php`: 6 testes unitários validando todas as factories e seus estados expressivos.

---

## 2. Detalhamento dos Arquivos Modificados / Criados

### 2.1. `routes/web.php`
- **Antes:** Rotas `/profile` (`edit`, `update`, `destroy`) declaradas sem middleware.
- **Depois:** Envelopadas sob `Route::middleware('auth')->group(function () { ... });`.
- **Racional:** Impede que requisições anônimas alcancem o `ProfileController`, prevenindo erros de execução (`500 Server Error` / chamadas em `null`) e redirecionando automaticamente visitantes para `/login`.

### 2.2. `app/Models/User.php`
- **Adições:**
  - `public function hasRole(string $roleName): bool`
  - `public function isAdmin(): bool`
  - Tipagem de retorno `roles(): BelongsToMany`
- **Modificações:**
  - `canAccessPanel(Panel $panel): bool` atualizado de `return true;` para `return $this->isAdmin();`.
- **Racional:** Garante que apenas usuários com a role `Admin` associada na tabela pivot `role_user` tenham permissão de acessar o painel administrativo do Filament (`/admin`), retornando `403 Forbidden` para qualquer outro usuário.

### 2.3. `app/Models/Event.php`
- **Adições:** Import e uso da trait `Illuminate\Database\Eloquent\Factories\HasFactory`.
- **Racional:** Habilita o uso de `Event::factory()` nos seeders e testes da aplicação.

### 2.4. `database/factories/NewsFactory.php`
- **Modificações:** Removida a variável estática `$user_id = 1`. Campos `autor` e `category_id` agora utilizam `User::factory()` e `Category::factory()` respectivamente.
- **Racional:** Permite a instanciação autossuficiente e idiopática de notícias em bancos de dados em memória limpos (`:memory:`), sem exigir pré-seeding manual.

### 2.5. `database/factories/CategoryFactory.php` (Criado)
- **Definição:** Gera categorias com `name` e `slug` únicos via Faker e `Str::slug()`.

### 2.6. `database/factories/EventFactory.php` (Criado)
- **Definição:** Gera eventos completos com `title`, `slug`, `description`, `start_time`, `end_time`, `location`, `banner_image` e `registration_link`.
- **Estados:** `upcoming()` (data futura) e `past()` (data passada).

### 2.7. `database/factories/ProjectFactory.php`
- **Modificações:** Adicionado campo `'status' => 'Em andamento'` na definição padrão.
- **Estados:** `inProgress()` e `completed()` (com progresso 100%).

### 2.8. `database/factories/RoleFactory.php`
- **Modificações:** Adicionado `$model = Role::class`.
- **Estados:** `admin()` e `educator()`.

### 2.9. `database/factories/UserFactory.php`
- **Modificações:** Adicionados campos auxiliares (`bio`, `position`, `last_name`).
- **Estados:** `admin()` e `educator()` utilizando callbacks `afterCreating` para vincular automaticamente as respectivas roles via `firstOrCreate`.

### 2.10. `resources/views/layouts/navigation.blade.php`
- **Desktop:** Desaninhado o `<x-nav-link>` de `PodPink` de dentro do `<x-nav-link>` de `LTD`. Atualizados os seletores de `:active` para wildcard (`news.*`, `ltd*`, `events.*`, `educators.*`).
- **Mobile:** Inseridos `<x-responsive-nav-link>` para `Notícias` (`news.index`) e `LTD` (`ltd`), garantindo paridade 1:1 com a barra desktop.

### 2.11. `tests/Feature/SecurityTest.php` (Criado)
- Cobre redirecionamento de usuários anônimos ao acessar rotas `/profile` (GET, PATCH, DELETE).
- Cobre bloqueio anônimo a `/admin`.
- Cobre bloqueio `403 Forbidden` para usuários autenticados comuns ou com role `Educador`.
- Cobre permissão `200 OK` para administradores no painel `/admin`.
- Valida os métodos `hasRole()` e `isAdmin()` do modelo `User`.

### 2.12. `tests/Feature/NavigationTest.php` (Criado)
- Valida a presença dos 6 links principais no menu.
- Valida por regex/DOM que não existem tags `<a>` aninhadas dentro de outras tags `<a>`.
- Valida exibição condicional para visitantes vs usuários autenticados.

### 2.13. `tests/Unit/DatabaseFactoriesTest.php` (Criado)
- Valida a criação e estados de `User`, `Role`, `Category`, `News`, `Event` e `Project`.
