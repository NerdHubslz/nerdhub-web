# Relatório de Análise de QA & Infraestrutura de Testes — NerdHub Web

**Autor:** Explorer 3 (QA & Test Infra Explorer)  
**Data:** 25 de Agosto de 2026  
**Status:** Concluído  
**Público-Alvo:** Equipe de Engenharia / Desenvolvedores (Explicado de Sênior para Júnior)

---

## 1. Introdução Pedagógica & Visão Geral da Arquitetura

Fala, dev! Se você está chegando agora no projeto ou quer entender como garantimos que o **NerdHub Web** nunca quebre em produção, este relatório foi feito para você. 

No desenvolvimento de software profissional, os **testes automatizados** são como a rede de segurança dos trapezistas de circo: eles nos dão a confiança necessária para fazer alterações rápidas no código, adicionar novos recursos e refatorar sem o medo constante de quebrar algo que já funcionava ontem (o que chamamos de *regressão*).

### O que é o NerdHub Web?
O NerdHub Web é uma aplicação moderna baseada no ecossistema **Laravel 12 (PHP 8.2+)** com:
- **Backend & Painel Administrativo:** Laravel 12 + Filament v4 (uma ferramenta incrível para geração de painéis administrativos).
- **Frontend & Templates:** Laravel Blade + Alpine.js + Tailwind CSS + Vite 7.
- **Camada de Dados:** Eloquent ORM com suporte a SQLite/PostgreSQL/MySQL.

Nesta análise, investigamos a fundo toda a esteira de validação, as configurações do `package.json` e `composer.json`, as suítes de testes existentes (Pest/PHPUnit) e desenhamos a estratégia para a **Suíte de Testes E2E Opaque-Box (Tiers 1 a 4)**.

---

## 2. Diagnóstico da Infraestrutura Atual de Testes

Vamos entender o que já está configurado no projeto e o que ainda precisa ser criado ou ajustado:

### 2.1 Backend: Pest PHP v4 + PHPUnit
No mundo PHP/Laravel moderno, o **Pest PHP** é o framework de testes mais elegante e expressivo do mercado. Ele roda em cima do PHPUnit, mas com uma sintaxe muito mais limpa e legível (estilo `it('does something', function () { ... })` semelhante ao Jest/Vitest no ecossistema JavaScript).

- **Pacotes instalados (`composer.json`):**
  - `pestphp/pest`: `^4.1` (Pest v4)
  - `pestphp/pest-plugin-laravel`: `^4.0` (Integração oficial com o ciclo de vida do Laravel)
  - `mockery/mockery`: `^1.6` (Para criação de mocks e dublês de teste)
  - `laravel/pint`: `^1.24` (Linter e formatador de código oficial do Laravel)
- **Configuração de Ambiente de Testes (`phpunit.xml`):**
  - O projeto está configurado de forma exemplar para isolamento em memória:
    - `DB_CONNECTION=sqlite` e `DB_DATABASE=:memory:` -> Isso faz com que os testes rodem ultra-rápidos sem precisar criar arquivos de banco de dados no disco.
    - `CACHE_STORE=array`, `SESSION_DRIVER=array`, `MAIL_MAILER=array`, `QUEUE_CONNECTION=sync` -> Garante que nenhum email real seja enviado e que filas executem na hora.
  - `tests/Pest.php` já inclui o trait `RefreshDatabase` na pasta `Feature`, garantindo que cada teste tenha um banco limpo e zerado.

### 2.2 Frontend & Scripts: Gaps no `package.json`
Quando olhamos para o `package.json`, vemos que ele contém apenas os scripts básicos do Vite:
```json
"scripts": {
    "build": "vite build",
    "dev": "vite"
}
```
**O que isso significa na prática?**
1. **Falta de Scripts de Qualidade no Frontend:** Não há scripts padronizados como `npm run lint` (ESLint), `npm run typecheck`, ou `npm test`.
2. **Ausência de Ferramenta E2E no Navegador:** Não há Playwright, Cypress ou Laravel Dusk configurados para testar o comportamento visual real do usuário no browser.

---

## 3. Inventário Detalhado dos Testes Existentes

Mapeamos todos os arquivos de teste presentes no diretório `tests/`:

| Arquivo de Teste | Tipo | Cenários Cobertos | Quantidade de Testes |
|---|---|---|:---:|
| `tests/Unit/ExampleTest.php` | Unitário | Teste placeholder (`expect(true)->toBeTrue()`) | 1 |
| `tests/Feature/ExampleTest.php` | Feature | Renderização da Home (`GET /` -> 200) | 1 |
| `tests/Feature/EducatorTest.php` | Feature | Listagem de educadores e filtro de não-educadores | 2 |
| `tests/Feature/ProfileTest.php` | Feature | Exibição de perfil, atualização, exclusão e senha incorreta | 5 |
| `tests/Feature/Auth/AuthenticationTest.php` | Feature | Login com sucesso, senha inválida e logout | 4 |
| `tests/Feature/Auth/RegistrationTest.php` | Feature | Renderização de tela e registro de novo usuário | 2 |
| `tests/Feature/Auth/PasswordResetTest.php` | Feature | Solicitação de link, renderização de tela e redefinição | 3 |
| `tests/Feature/Auth/PasswordUpdateTest.php` | Feature | Atualização de senha logado e validação de erro | 2 |
| `tests/Feature/Auth/PasswordConfirmationTest.php` | Feature | Confirmação de senha para ações sensíveis | 2 |
| `tests/Feature/Auth/EmailVerificationTest.php` | Feature | Notificação de verificação e confirmação de email | 3 |
| **TOTAL** | | **Cobertura concentrada quase 100% no Laravel Breeze** | **25 testes** |

### 💡 Diagnóstico do Sênior:
Os testes que existem atualmente foram quase todos gerados automaticamente pelo pacote de autenticação (**Laravel Breeze**). As regras de negócio exclusivas do NerdHub (Notícias, Eventos, Projetos LTD, Vídeos do Podpink, Painel Administrativo Filament) estão com **0% de cobertura de testes automatizados**!

---

## 4. Matriz de Vulnerabilidades, Riscos e Gaps Críticos

Durante nossa auditoria estática do código, encontramos alguns pontos vitais que merecem atenção imediata:

### 🚨 Gap 1: Rota de Perfil desprotegida em `routes/web.php`
- **Arquivo:** `routes/web.php` (linhas 32 a 35)
- **Código atual:**
  ```php
  //todo adicionar midware de auth
  Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
  Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
  Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
  ```
- **Por que isso é perigoso?** O `ProfileController` tenta acessar `$request->user()->fill(...)`. Se um visitante anônimo (não autenticado) acessar `/profile`, `$request->user()` será `null`, causando um erro 500 (Fatal Error / NullPointerException) em vez de um redirecionamento seguro para a tela de login (`/login`).
- **Ação necessária:** Envolver essas rotas com `Route::middleware('auth')->group(...)` e escrever um teste que garanta que visitantes não logados são redirecionados com status 302.

---

### 🚨 Gap 2: Inconsistência e Falta de Model Factories
Para escrever testes de forma profissional e rápida, usamos **Factories** (fábricas de dados fictícios com Faker). Descobrimos que:
1. **`NewsFactory.php`:** Possui `"autor" => static::$user_id` onde `$user_id = 1` fixo. Se o teste rodar sem criar o User com ID 1 antes, o banco SQLite/Postgres vai rejeitar a gravação por violação de Chave Estrangeira (*Foreign Key Constraint*). A forma correta é associar dinamicamente: `'autor' => User::factory()`.
2. **`EventFactory.php`:** **Não existe!** Não é possível criar eventos via factory nos testes.
3. **`CategoryFactory.php`:** **Não existe!** Não é possível criar categorias dinamicamente nos testes.

---

### 🚨 Gap 3: Ausência de Mocks para APIs Externas (`YoutubeService`)
- **Arquivo:** `app/Services/YoutubeService.php`
- **O problema:** O serviço consome a API do YouTube (`googleapis.com`). Em um ambiente de testes ou CI/CD, nós **nunca** devemos fazer requisições HTTP reais para APIs externas, pois:
  - Ficaríamos sem cota de requisições rapidamente.
  - Se a internet cair ou o YouTube demorar para responder, nossos testes falhariam sem motivo.
- **Ação necessária:** Usar `Http::fake()` do Laravel nos testes do Podpink para simular retornos de sucesso e erros da API com previsibilidade.

---

### 🚨 Gap 4: Módulos de Negócio sem Nenhum Teste de Feature
As seguintes rotas e controladores públicos estão totalmente descobertos:
- `NewsController@index` (listagem, paginação, filtro `?category=slug`)
- `NewsController@show` (detalhe da notícia `/news/{slug}`, 404 para slug inexistente)
- `EventController@index` (separação de próximos eventos vs eventos passados)
- `EventController@show` (detalhe do evento `/events/{slug}`)
- `ProjectController@index` e `ProjectController@show` (projetos LTD)
- `PodpinkController@index` (renderização e fallback de vídeos)
- `Filament/Admin/Resources/*` (telas administrativas de CRUD)

---

## 5. Arquitetura da Suíte E2E Opaque-Box (Tiers 1 a 4)

### O que é um Teste E2E Opaque-Box?
"Opaque-Box" (ou Caixa-Preta) significa testar o sistema **olhando apenas para as entradas e saídas visíveis**, sem se preocupar com os detalhes internos de implementação de cada função. O teste se comporta exatamente como um usuário humano ou um cliente HTTP externo: ele clica em botões, preenche campos, segue links e verifica se as páginas certas aparecem com os dados esperados.

Dividimos nossa suíte em **4 Tiers de Confiabilidade Rígida**:

```
┌─────────────────────────────────────────────────────────────┐
│ TIER 4: End-to-End Admin Lifecycle & Mutation Integrity    │
│ (Criação no Painel Admin Filament -> Reflexo no Frontend)   │
├─────────────────────────────────────────────────────────────┤
│ TIER 3: Edge Cases, Security & Defensive Boundaries         │
│ (Rotas protegidas, Slugs 404, Validação de Erros, Mocks)    │
├─────────────────────────────────────────────────────────────┤
│ TIER 2: Core User Journeys & State Transitions              │
│ (Jornadas completas: Leitura, Filtros, Inscrição, Auth)     │
├─────────────────────────────────────────────────────────────┤
│ TIER 1: Smoke & Baseline Sanity                             │
│ (Todas as páginas públicas respondem 200 OK e carregam)     │
└─────────────────────────────────────────────────────────────┘
```

---

### 🟢 Tier 1: Smoke & Baseline Sanity (Sanidade Básica)
**Objetivo:** Garantir que nenhuma rota pública principal esteja "quebrada" (500) logo de cara e que o layout básico renderize perfeitamente.

**Matriz de Testes Tier 1:**
1. `T1.1`: `GET /` (Home) retorna 200 OK com título, navbar, hero section e rodapé.
2. `T1.2`: `GET /news` (Listagem de Notícias) retorna 200 OK.
3. `T1.3`: `GET /events` (Listagem de Eventos) retorna 200 OK.
4. `T1.4`: `GET /ltd` (Projetos do Laboratório) retorna 200 OK.
5. `T1.5`: `GET /educadores` (Página de Educadores) retorna 200 OK.
6. `T1.6`: `GET /podpink` (Página do Podpink) retorna 200 OK.
7. `T1.7`: `GET /login` e `GET /register` retornam 200 OK com seus formulários.

---

### 🔵 Tier 2: Core User Journeys & State Transitions (Jornadas do Usuário)
**Objetivo:** Simular os fluxos mais importantes que os visitantes e membros realizam no NerdHub.

**Matriz de Testes Tier 2:**
1. **Jornada de Leitura de Notícias:**
   - Criar categoria "Inteligência Artificial" e 3 notícias com diferentes categorias.
   - Acessar `/news` e verificar que todas aparecem.
   - Filtrar por `?category=inteligencia-artificial` e checar se apenas as notícias corretas são exibidas.
   - Clicar em uma notícia e validar se a página `/news/{slug}` exibe título, autor, data formatada e conteúdo HTML.
2. **Jornada de Eventos:**
   - Criar 1 evento com data futura (`start_time > now()`) e 1 evento com data passada (`start_time < now()`).
   - Acessar `/events` e validar que o evento futuro aparece na seção "Próximos Eventos" e o passado na seção "Eventos Anteriores".
   - Acessar `/events/{slug}` e checar detalhes, local e link de inscrição.
3. **Jornada de Projetos LTD:**
   - Criar projeto com tecnologias (`['Laravel', 'Tailwind']`) e galeria de imagens.
   - Acessar `/ltd` e validar os cards.
   - Acessar `/ltd/{id}` e validar renderização de tecnologias, progresso e documentos anexos.
4. **Jornada de Autenticação e Perfil:**
   - Registrar novo usuário via `/register`.
   - Realizar login via `/login`.
   - Acessar `/profile`, atualizar nome/email e verificar persistência no banco.
   - Realizar logout e verificar que a sessão foi destruída.

---

### 🟡 Tier 3: Edge Cases, Security & Defensive Boundaries (Limites e Segurança)
**Objetivo:** Provar que o sistema é resiliente contra erros, ataques e falhas de serviços externos.

**Matriz de Testes Tier 3:**
1. **Segurança de Rotas Privadas:**
   - Visitante anônimo tenta acessar `/profile` -> DEVE ser redirecionado para `/login` (Status 302, nunca 500).
   - Visitante anônimo tenta acessar `/dashboard` -> DEVE ser redirecionado para `/login`.
2. **Tratamento Gracioso de Erros 404 (Not Found):**
   - Acessar `/news/slug-que-nao-existe` -> Retorna 404 amigável sem crash.
   - Acessar `/events/evento-inexistente` -> Retorna 404 amigável.
   - Acessar `/ltd/999999` -> Retorna 404 amigável.
3. **Resiliência a Falhas de APIs Externas:**
   - Testar o `YoutubeService` quando a chave `YOUTUBE_API_KEY` for nula -> Retorna array vazio `[]` e exibe mensagem amigável no template do Podpink sem quebrar a tela.
   - Testar o `YoutubeService` quando a API do Google retornar HTTP 500 ou Timeout -> Tratar no `try/catch` e retornar `[]`.
4. **Validações Rígidas de Formulários:**
   - Tentar registrar com email duplicado ou senhas não coincidentes -> Retorna erros de validação na sessão.
   - Tentar atualizar perfil com email inválido -> Retorna erro no campo `email`.

---

### 🔴 Tier 4: End-to-End Admin Lifecycle & Mutation Integrity (Ciclo Completo Admin/Frontend)
**Objetivo:** Garantir a integridade ponta a ponta: tudo o que é gerenciado no painel administrativo Filament se reflete perfeitamente no site público.

**Matriz de Testes Tier 4:**
1. **Ciclo de Vida de Notícias:**
   - Logar como Administrador no painel `/admin`.
   - Criar uma nova Categoria via Filament ("Desenvolvimento Web").
   - Criar uma nova Notícia vinculada a essa categoria, com título, imagem e conteúdo formatado.
   - Acessar o frontend público (`/` e `/news`) e verificar se a notícia recém-criada é exibida com todos os dados.
   - Voltar ao painel e editar o título da notícia -> Verificar a alteração no frontend.
   - Excluir a notícia no painel -> Verificar se ela sumiu do frontend e se a URL antiga agora retorna 404.
2. **Ciclo de Vida de Eventos:**
   - Criar evento futuro no Filament -> Verificar no frontend público em "Próximos Eventos".
   - Alterar data do evento para o passado no Filament -> Verificar que o evento mudou automaticamente para a aba "Eventos Passados" no frontend.

---

## 6. Recomendações Práticas e Próximos Passos

Para que a equipe possa implementar e manter essa suíte com excelência, recomendamos o seguinte plano de ação:

1. **Correções Imediatas no Código:**
   - Adicionar middleware `auth` no grupo de rotas `/profile` em `routes/web.php`.
   - Corrigir `NewsFactory.php` para usar `'autor' => User::factory()`.
   - Criar `CategoryFactory.php` e `EventFactory.php`.
2. **Aprimoramento dos Scripts no `package.json`:**
   - Adicionar scripts:
     ```json
     "scripts": {
         "dev": "vite",
         "build": "vite build",
         "lint": "pint --test",
         "lint:fix": "pint",
         "test": "php artisan test"
     }
     ```
3. **Criação dos Novos Arquivos de Teste Pest:**
   - `tests/Feature/SmokeTest.php` (Tier 1)
   - `tests/Feature/NewsTest.php` (Tier 2 e 3)
   - `tests/Feature/EventTest.php` (Tier 2 e 3)
   - `tests/Feature/ProjectTest.php` (Tier 2 e 3)
   - `tests/Feature/PodpinkTest.php` (Tier 2 e 3 com `Http::fake()`)
   - `tests/Feature/AdminLifecycleTest.php` (Tier 4)

---

## 7. Conclusão
O projeto **NerdHub Web** possui uma base técnica muito sólida (Laravel 12 + Pest v4 + Filament v4 + Vite), mas apresentava uma lacuna importante de cobertura nos seus módulos de negócio principais. Com a arquitetura de **Tiers 1 a 4** desenhada neste relatório, a equipe tem um mapa claro, seguro e escalável para blindar a aplicação contra qualquer regressão.
