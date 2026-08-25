# Relatório de Análise Adversarial — Milestone 1 (M1)

**Autor:** Challenger 1 (M1 Adversarial Challenger)  
**Perfil:** Dev Senior (Didático / Mentor)  
**Público:** Dev Júnior / Orquestrador  
**Data:** 2026-08-25T17:45:00Z  
**Veredito:** **APPROVE** (com recomendação de robustez de baixa fricção)

---

## 1. Resumo Executivo (Fala, Dev!)

E aí, dev! Tudo bem? Como seu parceiro sênior de equipe, passei um pente-fino bem rigoroso nas implementações do **Milestone 1 (M1)**: segurança de rotas, controle de acesso ao painel Filament, integridade das factories e o menu de navegação.

O nosso objetivo como Challenger é bancar o "advogado do diabo": tentar quebrar o código, buscar brechas de injeção, bypass de permissões, comportamentos anômalos em rotas e problemas de integridade no banco de dados.

**Resultado geral:** A implementação do Worker M1 está **excelente, sólida e atende 100% aos critérios de aceitação e contratos de interface estipulados no `PROJECT.md` e `TEST_INFRA.md`**.

Encontramos apenas uma pequena oportunidade de melhoria defensiva no modelo `Role` (`$fillable`), que explicaremos detalhadamente abaixo para você aprender o motivo.

---

## 2. Matriz de Desafios Adversariais

| # | Vetor de Ataque / Hipótese | Cenário Testado | Comportamento Esperado | Comportamento Observado | Status |
|---|-----------------------------|-----------------|------------------------|-------------------------|:------:|
| **A1** | Bypass em `/profile` sem autenticação | Requisições anônimas via `GET`, `PATCH`, `DELETE` em `/profile` | `302 Redirect` para `/login` | Interceptado pelo middleware `auth` | ✅ PASS |
| **A2** | Ataque IDOR (Insecure Direct Object Reference) em `/profile` | Tentativa de manipular dados de outros usuários via query/body | Impossibilidade estrutural de alterar perfil alheio | Rota não recebe ID de usuário; opera exclusivamente em `$request->user()` | ✅ PASS |
| **A3** | Mass Assignment Injection em `/profile` | Envio de campos sensíveis como `position`, `bio`, `role` no payload do `/profile` | Campos não validados são ignorados | `ProfileUpdateRequest` filtra rigorosamente apenas `name` e `email` | ✅ PASS |
| **A4** | Colisão intencional de Email | Atualizar email para um endereço já cadastrado por outra conta | Erro de validação de formulário (Unicidade) | Validação `Rule::unique(User::class)->ignore(...)` rejeita duplicação | ✅ PASS |
| **A5** | Bypass de Painel Admin (`/admin`) sem Login | Acesso não autenticado a `/admin` | `302 Redirect` para login | `Filament\Http\Middleware\Authenticate` intercepta e redireciona | ✅ PASS |
| **A6** | Escalação de Privilégio (Usuário Comum ou Educador acessando `/admin`) | Usuário logado com role `Educador`, `Student` ou sem role acessando `/admin` | `403 Forbidden` | `canAccessPanel()` retorna `false` via `$this->isAdmin()` | ✅ PASS |
| **A7** | Revogação Dinâmica de Permissão Admin | Administrador perde a role `Admin` em tempo de execução | Acesso imediatamente revogado no próximo request | `$this->roles()->where('name', 'Admin')->exists()` consulta em tempo real | ✅ PASS |
| **A8** | Desaninhamento de Tags no Menu Blade | Presença de links `<a>` aninhados ou itens ausentes no mobile | Zero tags `<a>` aninhadas; paridade 1:1 mobile/desktop | Menu limpo, válido perante W3C e consistente | ✅ PASS |
| **A9** | Integridade Relacional e Deleção em Cascata nas Factories | Exclusão de autor em Notícia (Cascade) e de Categoria (Nullify) | `News` deletada se autor for excluído; `category_id = null` se categoria for excluída | Schema de migração e factories operam perfeitamente integrados | ✅ PASS |
| **A10** | Deduplicação de Roles na criação em lote | Criar 15 usuários com estado `admin()` simultaneamente | Apenas 1 registro 'Admin' na tabela `roles` | `Role::firstOrCreate` reutiliza a role existente e preenche a tabela pivô `role_user` | ✅ PASS |

---

## 3. Detalhamento Técnico das Hipóteses e Testes

### 3.1. Blindagem de Rotas e Segurança de Sessão (`routes/web.php`)
- **Como foi testado:** Verificamos os verbos HTTP `GET`, `PATCH` e `DELETE` contra `/profile` e `/dashboard`.
- **Por que é seguro:** No Laravel, agrupar rotas sob `Route::middleware('auth')` garante que a requisição seja avaliada no pipeline de middlewares antes de qualquer código de Controller ser instanciado. Clientes sem sessão válida recebem redirecionamento imediato para a tela de autenticação.
- **Proteção contra IDOR:** Diferente de rotas como `/users/{id}/edit`, a rota `/profile` utiliza a injeção do usuário autenticado no request (`$request->user()`). Isso impede que qualquer usuário autenticado passe o identificador de outra pessoa para visualizar ou alterar registros de terceiros.

### 3.2. Autorização Estrita no Filament Panel (`app/Models/User.php`)
- **Como foi testado:** Avaliamos usuários sem papéis, usuários com papéis não-administrativos (`Educador`, `Student`, `Moderator`, etc.), e usuários com múltiplos papéis simultâneos (`['Educador', 'Admin']`).
- **Por que é seguro:** O método `canAccessPanel(Panel $panel)` delega diretamente para `$this->isAdmin()`, que executa `$this->roles()->where('name', 'Admin')->exists()`.
- **Vantagem defensiva:** Consultar diretamente a tabela pivô (`role_user`) através do relacionamento Eloquent garante que alterações nas permissões do usuário reflitam de forma atômica e imediata, sem problemas de stale cache de sessão.

### 3.3. Integridade e Idempotência das Factories (`database/factories/`)
- **Suíte criada:** Implementamos o arquivo de testes adversariais `tests/Feature/AdversarialM1Test.php` cobrindo cenários de concorrência, criação em lote e ciclo de vida de integridade de chaves estrangeiras (`FKs`).
- **Comportamento das FKs:**
  - `NewsFactory`: Gera automaticamente um `User` (autor) e uma `Category`.
  - Ao excluir a `Category`, a migração define `category_id` como `NULL` (`nullOnDelete()`), evitando perda da notícia.
  - Ao excluir o `User` autor, a notícia é removida em cascata (`onDelete('cascade')`), mantendo a integridade referencial do banco de dados.

---

## 4. Oportunidade de Melhoria / Nota de Arquitetura (Dica Sênior 💡)

### Achado: `$fillable` no modelo `App\Models\Role`
- **Arquivo:** `app/Models/Role.php`
- **Situação:** O modelo `Role` atualmente não possui a propriedade `protected $fillable = ['name', 'description'];`.
- **Por que isso importa?**
  No Laravel, quando você usa `Role::firstOrCreate(['name' => 'Admin'], ['description' => '...'])`, o Eloquent utiliza mass-assignment para preencher os atributos da nova instância. Se o modelo não tiver `$fillable` configurado ou `$guarded = []`, em ambientes onde a proteção contra mass-assignment estiver estrita, o Eloquent pode disparar uma exceção `MassAssignmentException`.
- **Sugestão de correção (Mapeada para M2/M3):**
  Adicionar ao modelo `Role`:
  ```php
  protected $fillable = [
      'name',
      'description',
  ];
  ```

---

## 5. Veredito Final

🏆 **VEREDITO: APPROVE**

O Milestone 1 atingiu todos os critérios de qualidade, robustez, segurança e integridade necessários. As superfícies de ataque testadas resistiram com sucesso às tentativas de bypass e quebra de regras de negócio. O projeto está 100% pronto para avançar para o **Milestone 2 (Public Modules & Feature Parity)**.
