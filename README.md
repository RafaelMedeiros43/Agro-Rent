# AgroRent — Aluguer de máquinas agrícolas

Projeto de Programação Web 2026/2027 (Laravel 12 + MySQL + Eloquent, arquitetura MVC).

- Estrutura do projeto e divisão do trabalho: [`docs/ESTRUTURA_E_DIVISAO.md`](docs/ESTRUTURA_E_DIVISAO.md)
- Requisitos: [`docs/requisitos.txt`](docs/requisitos.txt)
- Nomes combinados entre as partes (tabelas, rotas, serviços, API): [`docs/CONTRATOS.md`](docs/CONTRATOS.md)
- Sistema visual (cores, tipografia, componentes): [`DESIGN.md`](DESIGN.md)

## Requisitos da máquina

- **XAMPP** com PHP 8.2 (Apache + MySQL/MariaDB). O Laravel 12 corre no PHP 8.2; o Laravel 13 não.
- Composer 2 e Node 20+.

## Instalação com o XAMPP (Windows)

1. **Extensão `zip` do PHP:** em `C:\xampp\php\php.ini`, tirar o `;` da linha `;extension=zip`
   (o Composer precisa dela).
2. **Porta 3306 livre:** se houver outro MySQL instalado (ex.: o serviço `MySQL80`), desligá-lo na PowerShell
   como administrador (`Stop-Service MySQL80`); senão o MySQL do XAMPP não arranca.
3. No **XAMPP Control Panel**, carregar em **Start** no **Apache** e no **MySQL**.
4. Criar a base de dados (no phpMyAdmin, em http://localhost/phpmyadmin, ou na linha de comandos):

   ```sql
   CREATE DATABASE agrorent CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```

5. Na pasta do projeto, **na PowerShell** (no Git Bash o Composer pode bloquear no `unzip`):

   ```powershell
   composer install
   npm install
   npm run build
   copy .env.example .env
   php artisan key:generate
   php artisan migrate:fresh --seed
   php artisan storage:link
   ```

   O `.env.example` já vem com `DB_USERNAME=root` e `DB_PASSWORD=` vazio, que é o que o XAMPP usa por omissão.

6. **Abrir o site**, de uma destas formas:
   - **Com o Apache do XAMPP** (porta 8080): acrescentar ao fim de `C:\xampp\apache\conf\extra\httpd-vhosts.conf`
     (trocando o caminho pelo da pasta do projeto), pôr `APP_URL=http://localhost:8080` no `.env` e reiniciar
     o Apache no Control Panel:

     ```apache
     Listen 8080
     <VirtualHost *:8080>
         DocumentRoot "C:/caminho/para/Agro-Rent/public"
         <Directory "C:/caminho/para/Agro-Rent/public">
             AllowOverride All
             Require all granted
         </Directory>
     </VirtualHost>
     ```

     O Apache tem de apontar para a pasta **`public/`** e não para a raiz do projeto. Usa-se a porta 8080 para o
     `localhost` normal (dashboard do XAMPP e phpMyAdmin) continuar a funcionar.
   - **Sem configurar o Apache:** `php artisan serve` → http://localhost:8000 (precisa só do MySQL do XAMPP ligado).

Durante o desenvolvimento, `npm run dev` recompila o CSS/JS automaticamente; sem ele, correr `npm run build`
depois de mudar CSS ou JS.

**Emails:** com `MAIL_MAILER=log` (valor do `.env.example`), os emails não são enviados: a ligação de recuperação
da palavra-passe fica escrita em `storage/logs/laravel.log`.

## Testes

```bash
php artisan test
```

Os testes usam SQLite em memória (ver `phpunit.xml`), não tocam na base de dados MySQL nem na rede.

## Arquitetura (MVC)

| Camada | Onde |
|---|---|
| **Model** | `app/Models` (Eloquent), `app/Enums` (estados) |
| **View** | `resources/views` (Blade + Bootstrap 5), layout em `layouts/app.blade.php` |
| **Controller** | `app/Http/Controllers` (web), `Admin/` (administração), `Api/V1/` (API REST) |
| Validação | `app/Http/Requests` (Form Requests) |
| Regras de negócio | `app/Services` |
| Autorização | `app/Http/Middleware` (papéis) + verificação de dono nos controllers |
| API (JSON) | `app/Http/Resources`, `routes/api.php` |

## Contas de demonstração

Criadas pelo `php artisan migrate:fresh --seed`. Palavra-passe de todas: **`password`**.

| Papel | Email |
|---|---|
| Administrador | `ADMIN_EMAIL` do `.env` (por omissão `admin@agrorent.test`) |
| Cliente demo (com alugueres em vários estados) | `DEMO_CLIENT_EMAIL` do `.env` (por omissão `cliente@agrorent.test`) |

Há ainda pelo menos 20 clientes gerados pela factory, também com a palavra-passe `password`.

## Autenticação

- **Web:** Laravel Breeze (Blade), com email e palavra-passe (registo, entrar, sair, recuperar palavra-passe).
  Quem se regista fica sempre com o papel `cliente`. Antes de usar a aplicação, o cliente tem de completar
  o perfil (morada, telefone, NIF).
- **API:** Laravel Sanctum. O token envia-se no cabeçalho `Authorization: Bearer <token>`. Cria-se na linha de
  comandos (trocar o email para o utilizador que se quer):

  ```powershell
  php artisan tinker --execute="echo App\Models\User::where('email','admin@agrorent.test')->first()->createToken('dev')->plainTextToken;"
  ```

## API REST (`/api/v1`)

Exemplos prontos a correr em [`docs/api.http`](docs/api.http) (extensão REST Client do VS Code).
As respostas são sempre JSON. Os erros também, com a mensagem em português:

| Código | Quando |
|---|---|
| 401 | sem token ou com token inválido |
| 403 | sem permissão (ex.: cliente numa rota de admin, ou um aluguer de outro cliente) |
| 404 | o recurso não existe |
| 422 | dados inválidos ou regra de negócio recusada (ex.: máquina já alugada nessas datas) |

## Segurança (RNF01)

| Ameaça | Proteção |
|---|---|
| Palavras-passe roubadas da BD | hash **bcrypt** (cast `hashed` no `User`); os tokens da API também só ficam guardados em hash |
| Força bruta no login | 5 tentativas por email + IP, depois bloqueia 60 s |
| CSRF | `@csrf` em todos os formulários; um pedido sem token é recusado com **419** |
| XSS | todo o texto é mostrado com `{{ }}` do Blade, que escapa o HTML |
| Injeção de SQL | só Eloquent / query builder com parâmetros, nunca input do utilizador colado no SQL |
| Comunicação | em produção (`APP_ENV=production`) todos os links usam **HTTPS** (`URL::forceScheme` no `AppServiceProvider`); pôr também `SESSION_SECURE_COOKIE=true` no `.env` |
| Acessos | middleware `role:admin` nas rotas de administração; o dono de cada aluguer/pagamento é verificado no controller |

Os testes destas proteções estão em `tests/Feature/SecurityTest.php`.
