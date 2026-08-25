# Handoff Report — Milestone 1 (Security & Auth Explorer)

**De:** Explorer 1 (`.agents/explorer_m1_1`)  
**Para:** Orchestrator & Implementer (Worker M1)  
**Data:** 2026-08-25T17:31:00Z  
**Status:** Hard Handoff (Análise e Desenho Concluídos)

---

## 1. Observation

1. **`routes/web.php` (Linhas 32-35):**
   ```php
   //todo adicionar midware de auth
   Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
   Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
   Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
   ```
   As rotas `/profile` estão declaradas no escopo global sem nenhum middleware de autenticação (`auth`), permitindo acesso direto por requisições anônimas.

2. **`app/Http/Controllers/ProfileController.php` (Linhas 17-22, 27-38, 43-59):**
   ```php
   public function edit(Request $request): View
   {
       return view('profile.edit', [
           'user' => $request->user(),
       ]);
   }
   ```
   Quando o usuário não está autenticado, `$request->user()` retorna `null`. O acesso à view gera `500 Server Error` e requisições `PATCH`/`DELETE` anônimas causam erros fatais (`Call to a member function on null`).

3. **`app/Models/User.php` (Linhas 62-65 e 67-70):**
   ```php
   public function canAccessPanel(Panel $panel): bool
   {
       return true;
   }

   public function roles()
   {
       return $this->belongsToMany(Role::class);
   }
   ```
   O modelo `User` implementa `FilamentUser`, mas o método `canAccessPanel` retorna incondicionalmente `true`, permitindo que qualquer usuário autenticado acesse `/admin` e todos os recursos de CRUD.

4. **`database/migrations/2025_12_05_153302_create_roles_table.php` e `2025_12_05_153533_create_role_user_table.php`:**
   A tabela `roles` possui as colunas `id`, `name` (unique), `description`, e a tabela pivot `role_user` vincula `user_id` e `role_id`.

5. **`tests/Feature/ProfileTest.php`:**
   Todos os testes existentes utilizam `actingAs($user)`. Não existem testes verificando o comportamento de requisições por visitantes anônimos para `/profile`.

6. **`tests/Feature/SecurityTest.php`:**
   Atualmente não existe no repositório.

---

## 2. Logic Chain

1. **A partir da Observação 1 e 2:**
   As rotas de `/profile` dependem da existência de uma instância de `User` autenticado (`$request->user()`). A ausência de `middleware('auth')` permite que requisições não autenticadas cheguem ao Controller, disparando exceções de runtime e violando a integridade da sessão do usuário. Ao envolver as rotas sob o middleware `auth`, o Laravel redireciona qualquer requisição anônima automaticamente para `/login`.

2. **A partir da Observação 3 e 4:**
   O Filament 4 delega o controle de autorização de acesso ao painel para o método `canAccessPanel(Panel $panel): bool` do modelo autenticado. Com o retorno estático `true`, qualquer conta comum ganha privilégios administrativos. Utilizando o relacionamento Eloquent já existente `$this->roles()`, podemos verificar se o usuário possui a role `'Admin'` (`$this->roles()->where('name', 'Admin')->exists()`), garantindo que apenas administradores acessem o painel.

3. **A partir da Observação 5 e 6:**
   Para garantir que o comportamento de segurança esteja protegido contra regressões, a criação de `tests/Feature/SecurityTest.php` com testes cobrindo tanto o perfil (anônimo vs autenticado) quanto o Filament (anônimo vs usuário comum vs educador vs admin) valida 100% dos fluxos de autorização descritos no contrato de segurança do `PROJECT.md`.

---

## 3. Caveats

- **Seeder Determinístico de Roles:** O `RoleSeeder.php` atualmente usa factory com Faker aleatório. Embora não afete a lógica do modelo em produção/testes (já que os testes criam suas próprias roles via factories/seeders isolados em `:memory:`), recomenda-se que o `RoleSeeder` passe a criar as roles `'Admin'` e `'Educador'` deterministicamente via `firstOrCreate`.
- **Áreas não investigadas neste escopo:** Políticas granulares por recurso do Filament (Policies específicas por Model) não são necessárias para este Milestone, uma vez que o bloqueio em nível de painel (`canAccessPanel`) restringe completamente o acesso não autorizado.

---

## 4. Conclusion

1. **Em `routes/web.php`:** Agrupar as rotas `/profile` sob `Route::middleware('auth')->group(...)`.
2. **Em `app/Models/User.php`:**
   - Adicionar método `public function hasRole(string $roleName): bool { return $this->roles()->where('name', $roleName)->exists(); }`.
   - Adicionar método `public function isAdmin(): bool { return $this->hasRole('Admin'); }`.
   - Modificar `canAccessPanel(Panel $panel): bool` para retornar `$this->isAdmin()`.
3. **Em `tests/Feature/SecurityTest.php`:** Criar a suíte de testes de segurança com os 9 cenários detalhados no relatório de análise.

---

## 5. Verification Method

Para verificar de forma independente e automatizada:

1. **Inspeção de Código:**
   - Conferir `routes/web.php` para garantir que `/profile` está envelopado em `middleware('auth')`.
   - Conferir `app/Models/User.php` para garantir que `canAccessPanel` verifica a role `Admin`.
2. **Execução da Suíte de Testes:**
   ```bash
   php artisan test --filter=SecurityTest
   php artisan test --filter=ProfileTest
   php artisan test
   ```
3. **Condições de Invalidação:**
   - Se `GET /profile` sem autenticação retornar status `200` ou `500` ao invés de `302 Redirect` para `/login`.
   - Se `GET /admin` com usuário comum autenticado retornar status `200` ao invés de `403 Forbidden`.
   - Se `GET /admin` com usuário Admin autenticado retornar status `403` ao invés de `200 OK`.
