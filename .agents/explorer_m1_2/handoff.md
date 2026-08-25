# Handoff Report: Milestone 1 — Database & Factories Investigation

**Agent:** Explorer 2 (M1 - Database & Factories Explorer)  
**Working Directory:** `/home/bruno/Projetos/nerdhub-web/.agents/explorer_m1_2`  
**Target Milestone:** M1 (Security, Factories & Core Robustness)  
**Report Type:** Hard Handoff (Investigation Complete)

---

## 1. Observation

1. **`NewsFactory.php` Hardcoded Foreign Key:**
   - **Arquivo:** `database/factories/NewsFactory.php`, linhas 15 e 29:
     ```php
     15: static $user_id = 1;
     ...
     29: "autor"=>static::$user_id,
     ```
   - **Constraint:** `database/migrations/2025_11_12_141504_create_news_table.php`, linha 21:
     ```php
     21: $table->foreignId('autor')->constrained('users')->onDelete('cascade');
     ```
   - **Comportamento:** Ao executar testes isolados com `RefreshDatabase`, a tabela `users` está inicialmente vazia. Inserir `autor = 1` gera `QueryException: FOREIGN KEY constraint failed`.

2. **Ausência de `HasFactory` no modelo `Event.php`:**
   - **Arquivo:** `app/Models/Event.php`, linhas 5-8:
     ```php
     5: namespace App\Models;
     6: 
     7: use Illuminate\Database\Eloquent\Model;
     8: 
     9: class Event extends Model
     ```
   - **Comportamento:** A trait `Illuminate\Database\Eloquent\Factories\HasFactory` não está presente no modelo `Event`. Chamadas a `Event::factory()` resultam em `BadMethodCallException`.

3. **Inexistência de `CategoryFactory.php` e `EventFactory.php`:**
   - **Diretório:** `database/factories/` contém apenas:
     - `NewsFactory.php`
     - `ProjectFactory.php`
     - `RoleFactory.php`
     - `UserFactory.php`
   - Os modelos `Category` e `Event` carecem de factories correspondentes.

4. **`ProjectFactory.php` sem campo `status` explícito:**
   - **Arquivo:** `database/factories/ProjectFactory.php`, linhas 20-41.
   - **Migration:** `database/migrations/2025_12_05_150758_create_projects_table.php`, linha 24 (`$table->string('status')->default('Em andamento');`).
   - Falta de estados expressivos para testes de filtro (`inProgress()`, `completed()`).

5. **`RoleFactory.php` e `UserFactory.php` sem estados de negócio:**
   - **`RoleFactory.php`:** Gera nomes aleatórios (`$this->faker->name`), sem estados para `Admin` e `Educador`.
   - **`UserFactory.php`:** Possui apenas estado `unverified()`, exigindo que testes criem e associem roles manualmente via `attach()`.

---

## 2. Logic Chain

1. **Premissa 1:** A infraestrutura de testes definida em `TEST_INFRA.md` adota Pest PHP com isolamento em memória (`:memory:`) e `use RefreshDatabase;`.
2. **Premissa 2:** Em um banco em memória zerado, nenhuma tabela contém registros até que sejam inseridos no escopo do teste.
3. **Passo 1 (NewsFactory):** Como `NewsFactory` aponta `autor` para o ID fixo `1` (linha 29) e a tabela `news` impõe chave estrangeira estrita para `users(id)`, qualquer teste que instancie `News::factory()->create()` sem criar previamente um usuário falha na persistência. A substituição por `'autor' => User::factory()` e `'category_id' => Category::factory()` garante autossuficiência e idiopatia.
4. **Passo 2 (Event Model & Factory):** Como `Event.php` não importa nem utiliza a trait `HasFactory`, o método estático `factory()` não existe no modelo. É mandatório adicionar `use HasFactory;` no model e criar `EventFactory.php` com suporte a estados temporais (`upcoming()`, `past()`) para alimentar os testes de `EventController` e `EventTest`.
5. **Passo 3 (CategoryFactory):** Como `NewsController` realiza filtros por `Category` (`GET /noticias?category={slug}`), é indispensável existir `CategoryFactory.php` para gerar categorias com slugs únicos.
6. **Passo 4 (Role & User Factory States):** O contrato de segurança (`PROJECT.md`) exige verificação da role `Admin` no método `canAccessPanel(Panel $panel): bool` e `Educador` no `EducatorController`. Criar estados `User::factory()->admin()` e `User::factory()->educator()` reduz boilerplate e elimina duplicação nos testes de autorização e segurança (M1, M3, M4).

---

## 3. Caveats

1. **Convenção de Nomenclatura das Roles:** Os seeders utilizam `'Admin'` e `'Educador'` (com inicial maiúscula). Os estados das factories devem respeitar exatamente essa capitalização (`'Admin'`, `'Educador'`).
2. **Campos de Imagens Faker:** `fake()->imageUrl()` pode retornar URLs placeholder externas; para testes em ambiente offline, isso não gera I/O de rede porque apenas a string da URL é salva no banco.
3. **Migrações e Schemas:** Nenhuma alteração de schema em `database/migrations/` é necessária; as correções são estritamente em código de models e factories.

---

## 4. Conclusion

A infraestrutura de dados e factories necessita de 5 intervenções pontuais e bem definidas para habilitar 100% da suíte de testes do Milestone 1 e posteriores:
1. **Adicionar `use HasFactory;`** em `app/Models/Event.php`.
2. **Refatorar `database/factories/NewsFactory.php`** removendo `$user_id = 1` e usando sub-factories dinâmicas.
3. **Criar `database/factories/CategoryFactory.php`**.
4. **Criar `database/factories/EventFactory.php`** com estados `upcoming()` e `past()`.
5. **Expandir `ProjectFactory.php`, `RoleFactory.php` e `UserFactory.php`** com estados semânticos (`admin()`, `educator()`, `inProgress()`, `completed()`).
6. **Implementar suíte de testes unitários** em `tests/Unit/DatabaseFactoriesTest.php` cobrindo todas as factories e seus estados.

O relatório técnico com os snippets de código prontos para drop-in replacement está disponível em:
`/home/bruno/Projetos/nerdhub-web/.agents/explorer_m1_2/analysis.md`.

---

## 5. Verification Method

Para que o Implementador verifique a eficácia das mudanças:

1. **Comando de Teste:**
   ```bash
   php artisan test --filter=DatabaseFactoriesTest
   # ou
   ./vendor/bin/pest tests/Unit/DatabaseFactoriesTest.php
   ```
2. **Condição de Sucesso:**
   - Todos os testes de instanciação e persistência de `News`, `Category`, `Event`, `Project`, `Role` e `User` devem passar com status verde (`PASS`) em SQLite `:memory:`.
3. **Arquivos a Inspecionar:**
   - `app/Models/Event.php` (presença da trait `HasFactory`)
   - `database/factories/NewsFactory.php` (ausência de `$user_id = 1`)
   - `database/factories/CategoryFactory.php` (arquivo criado)
   - `database/factories/EventFactory.php` (arquivo criado)
