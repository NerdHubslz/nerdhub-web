# Relatório de Análise Técnica — Segurança & Autenticação (Milestone 1)

**Autor:** Explorer 1 (Senior Dev Security & Auth)  
**Público-alvo:** Time de Desenvolvimento / Desenvolvedor Júnior  
**Data:** 25/08/2026  
**Status:** Concluído  

---

## 1. Sumário Executivo & Introdução Didática

Fala, dev! Tudo bem? Como seu parceiro sênior aqui na jornada do NerdHub, analisei detalhadamente a arquitetura de segurança do nosso portal web Laravel 12 + Filament 4.

Identificamos **duas falhas graves de segurança** que precisam da nossa atenção imediata no Milestone 1:
1. **Rotas de Perfil Expostas sem Autenticação (`/profile`):** Visitantes anônimos conseguem acessar as rotas de edição e exclusão de perfil, causando erros de execução e potenciais brechas.
2. **Painel Administrativo Filament Sem Restrição de Papel (`canAccessPanel`):** Qualquer usuário autenticado (mesmo um usuário comum recém-cadastrado no portal) tem acesso total de administrador ao painel `/admin`.

Abaixo, vou te explicar o "porquê", o "onde" e o "como resolver" de cada ponto de forma simples e direta, com exemplos práticos de código.

---

## 2. Vulnerabilidade 1: Rotas `/profile` Desprotegidas

### 📍 Localização
Arquivo: `routes/web.php` (linhas 32 a 35).

### 🔍 O que está acontecendo no código atual?
```php
// routes/web.php (linhas 32-35)
//todo adicionar midware de auth
Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
```

Repare que havia até um comentário `//todo adicionar midware de auth` deixado para trás! 

### 💣 Qual o impacto disso?
No Laravel, quando um usuário não está logado (`guest`) e faz uma requisição HTTP para `GET /profile`, o método `ProfileController::edit` tenta executar:
```php
public function edit(Request $request): View
{
    return view('profile.edit', [
        'user' => $request->user(), // Retorna NULL para visitantes!
    ]);
}
```
A view `profile.edit` tenta ler propriedades como `$user->name` ou `$user->email`, gerando um **Erro 500 (Internal Server Error)** feio na tela do usuário.

Pior ainda: se uma requisição `PATCH /profile` ou `DELETE /profile` for disparada por um visitante, `$request->user()->fill(...)` resulta em **Fatal Error: Call to a member function on null**.

### 🛡️ A Solução (Como funciona o Middleware no Laravel)
O middleware `auth` do Laravel intercepta a requisição antes que ela chegue ao Controller. Se o usuário não estiver logado, ele automaticamente redireciona a requisição para a rota `login` (`/login`).

```php
// routes/web.php (Código Proposto)
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});
```

---

## 3. Vulnerabilidade 2: Falha de Autorização no Filament Admin (`canAccessPanel`)

### 📍 Localização
Arquivo: `app/Models/User.php` (linhas 62 a 65).

### 🔍 O que está acontecendo no código atual?
```php
// app/Models/User.php
public function canAccessPanel(Panel $panel): bool
{
    return true; // ⚠️ PERIGO: Libera acesso total a qualquer um!
}
```

### 💣 Qual o impacto disso?
O Filament 4 implementa o contrato `Filament\Models\Contracts\FilamentUser`. Quando um usuário logado acessa `/admin`, o middleware `Filament\Http\Middleware\Authenticate` chama o método `$user->canAccessPanel($panel)`.

Como o método retorna incondicionalmente `true`, **qualquer pessoa** que criar uma conta comum via `/register` ganha passe livre para criar, editar e deletar Notícias, Categorias, Projetos e até gerenciar outros Usuários no painel administrativo! Essa é uma vulnerabilidade clássica de **Broken Access Control (OWASP Top 10 - A01)**.

### 🛡️ A Solução (Verificação de Roles)
Nosso banco de dados já possui a estrutura de Roles (tabelas `roles` e `role_user`) e o relacionamento Eloquent `$user->roles()`.
Devemos restringir o acesso para que apenas usuários vinculados à Role com nome `'Admin'` possam acessar o painel.

```php
// app/Models/User.php (Código Proposto)

/**
 * Verifica se o usuário tem uma determinada Role por nome.
 */
public function hasRole(string $roleName): bool
{
    return $this->roles()->where('name', $roleName)->exists();
}

/**
 * Helper para verificar se é Admin.
 */
public function isAdmin(): bool
{
    return $this->hasRole('Admin');
}

/**
 * Autorização de acesso ao painel Filament.
 */
public function canAccessPanel(Panel $panel): bool
{
    return $this->isAdmin();
}
```

---

## 4. Investigação da Estrutura de Banco de Dados, Relacionamentos e Seeders

### 4.1. Migrations e Tabelas
1. **Tabela `roles` (`database/migrations/2025_12_05_153302_create_roles_table.php`):**
   - `id`: Chave primária.
   - `name`: String única (ex: `'Admin'`, `'Educador'`).
   - `description`: String opcional.
   - `timestamps`.

2. **Tabela Pivot `role_user` (`database/migrations/2025_12_05_153533_create_role_user_table.php`):**
   - `user_id`: Foreign key para `users`.
   - `role_id`: Foreign key para `roles`.
   - `timestamps`.

3. **Relacionamentos Eloquent:**
   - Em `User.php`: `public function roles(): BelongsToMany { return $this->belongsToMany(Role::class); }`
   - Em `Role.php`: `public function users(): BelongsToMany { return $this->belongsToMany(User::class); }`

### 4.2. Diagnóstico dos Seeders Atuais
- `RoleSeeder.php`: Atualmente chama `Role::factory()->count(3)->create()`. O `RoleFactory` gera nomes aleatórios via `$this->faker->name`.
- **Problema:** Ao rodar `db:seed`, não há garantia de que a role `'Admin'` ou `'Educador'` existam de forma previsível no ambiente de desenvolvimento local.
- **Recomendação para Seeders:**
  ```php
  // database/seeders/RoleSeeder.php
  Role::firstOrCreate(['name' => 'Admin'], ['description' => 'Administrador do Sistema']);
  Role::firstOrCreate(['name' => 'Educador'], ['description' => 'Professores e Coordenadores']);
  ```
  E vincular a role `Admin` ao usuário de teste em `DatabaseSeeder.php`.

---

## 5. Estratégia de Testes Automatizados (`tests/Feature/SecurityTest.php`)

Para garantir que essas vulnerabilidades nunca mais voltem (regressão zero), desenhamos uma suíte completa de testes de segurança com Pest PHP v4 (`use RefreshDatabase;`).

### 🧪 Matriz de Cobertura de Testes de Segurança

| # | Cenário de Teste | Ação / Rota | Usuário / Estado | Resultado Esperado |
|---|------------------|-------------|------------------|--------------------|
| 1 | Proteção Guest - Profile Edit | `GET /profile` | Anônimo (Guest) | Redirecionamento para `/login` (302) |
| 2 | Proteção Guest - Profile Update | `PATCH /profile` | Anônimo (Guest) | Redirecionamento para `/login` (302) |
| 3 | Proteção Guest - Profile Destroy | `DELETE /profile` | Anônimo (Guest) | Redirecionamento para `/login` (302) |
| 4 | Acesso Autenticado ao Perfil | `GET /profile` | Usuário Autenticado | Status 200 (OK) e tela renderizada |
| 5 | Proteção Guest - Painel Admin | `GET /admin` | Anônimo (Guest) | Redirecionamento para login do Filament ou `/login` |
| 6 | Bloqueio de Usuário Comum no Admin | `GET /admin` | Usuário sem Roles | Status 403 (Forbidden) |
| 7 | Bloqueio de Outras Roles no Admin | `GET /admin` | Usuário com Role 'Educador' | Status 403 (Forbidden) |
| 8 | Acesso Liberado para Admin | `GET /admin` | Usuário com Role 'Admin' | Status 200 (OK) |
| 9 | Validação de Método Unitário | `canAccessPanel()` | Admin vs Não-Admin | Retorna `true` para Admin e `false` para outros |

### 📝 Código do Teste de Segurança Proposto (`tests/Feature/SecurityTest.php`)

```php
<?php

use App\Models\Role;
use App\Models\User;
use Filament\Facades\Filament;

test('unauthenticated users are redirected from profile edit to login', function () {
    $response = $this->get('/profile');
    $response->assertRedirect('/login');
});

test('unauthenticated users cannot update profile', function () {
    $response = $this->patch('/profile', [
        'name' => 'Hacker Name',
        'email' => 'hacker@example.com',
    ]);
    $response->assertRedirect('/login');
});

test('unauthenticated users cannot delete profile', function () {
    $response = $this->delete('/profile', [
        'password' => 'password',
    ]);
    $response->assertRedirect('/login');
});

test('authenticated users can access profile edit', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->get('/profile');

    $response->assertOk();
});

test('guests cannot access filament admin panel', function () {
    $response = $this->get('/admin');
    $response->assertRedirect();
});

test('regular users without admin role cannot access filament admin panel', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->get('/admin');

    $response->assertForbidden();
});

test('users with non-admin role cannot access filament admin panel', function () {
    $role = Role::create(['name' => 'Educador']);
    $user = User::factory()->create();
    $user->roles()->attach($role);

    $response = $this
        ->actingAs($user)
        ->get('/admin');

    $response->assertForbidden();
});

test('admin users with Admin role can access filament admin panel', function () {
    $adminRole = Role::create(['name' => 'Admin']);
    $admin = User::factory()->create();
    $admin->roles()->attach($adminRole);

    $response = $this
        ->actingAs($admin)
        ->get('/admin');

    $response->assertOk();
});

test('canAccessPanel returns true only for users with Admin role', function () {
    $panel = Filament::getPanel('admin');

    $regularUser = User::factory()->create();
    expect($regularUser->canAccessPanel($panel))->toBeFalse();

    $adminRole = Role::create(['name' => 'Admin']);
    $adminUser = User::factory()->create();
    $adminUser->roles()->attach($adminRole);

    expect($adminUser->canAccessPanel($panel))->toBeTrue();
});
```

---

## 6. Plano de Ação para o Implementer (Worker)

Para o Worker implementar com facilidade e precisão cirúrgica:

1. **Alterar `routes/web.php`:**
   - Envolver as rotas `profile.edit`, `profile.update` e `profile.destroy` dentro de `Route::middleware('auth')->group(...)`.
2. **Alterar `app/Models/User.php`:**
   - Adicionar os métodos auxiliares `hasRole(string $roleName): bool` e `isAdmin(): bool`.
   - Modificar `canAccessPanel(Panel $panel): bool` para retornar `$this->isAdmin()`.
3. **Criar `tests/Feature/SecurityTest.php`:**
   - Implementar os 9 cenários de teste documentados acima.
4. **Validar Suíte de Testes:**
   - Executar `php artisan test` e confirmar 100% de aprovação.
