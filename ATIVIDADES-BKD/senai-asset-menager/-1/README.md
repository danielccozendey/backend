Parte A: Questões Teóricas de Fixação
1. Evolução Arquitetural
Construir um MVC artesanal na Semana 12 ensinou na prática os fundamentos que o Laravel 11 abstrai e organiza:

Front Controller e roteamento: Centralizar entradas em public/index.php e mapear método HTTP + URI para ações de controller.

Autoloading PSR-4 e Composer: Resolver classes por namespace sem require_once manual.

Separação de responsabilidades: Manter consultas/dados no Model, coordenação HTTP no Controller, apresentação na View e middlewares para tarefas transversais (como logs e autenticação).

2. A Nova Arquitetura do Laravel 11
O Laravel 11 enxugou a estrutura padrão de pastas e arquivos de inicialização em comparação ao Laravel 9 e 10:

Menos arquivos boilerplate: Diversos arquivos em app/Http/Middleware/, app/Console/Kernel.php e vários arquivos em config/ deixaram de ser gerados por padrão (podendo ser publicados quando necessário).

Ponto central de configuração e inicialização: Fica em bootstrap/app.php, onde a aplicação é configurada via Application::configure(...) — definindo rotas (withRouting), middlewares (withMiddleware), exceções (withExceptions) e ajustes de inicialização.

3. Padrão 12-Factor App
O princípio de Config do 12-Factor App exige separar a configuração que varia entre ambientes (desenvolvimento, homologação, produção) do código:

Gravar senhas em config/database.php expõe segredos ao controle de versão (Git), amplia o impacto caso o repositório vaze e exige alterar código para mudar credenciais entre ambientes.

O .env mantém valores sensíveis fora do código versionado e permite que cada ambiente defina suas próprias credenciais com segurança.

4. O Papel da APP_KEY
A APP_KEY é a chave criptográfica usada pelo Laravel (via Encrypter) para cifrar e decifrar dados sensíveis, como cookies, sessões criptografadas e valores protegidos:

Alterar a APP_KEY em produção invalida imediatamente sessões ativas e cookies criptografados (forçando logins novamente) e torna ilegíveis quaisquer dados persistidos no banco que tenham sido criptografados com a chave antiga (por exemplo, tokens ou campos cifrados), podendo causar falhas de descriptografia ou perda de acesso a esses registros.

5. Isolamento de Diretórios
Apontar o servidor web (Nginx/Apache) para public/ garante que apenas o front controller (public/index.php) e ativos estáticos públicos sejam acessíveis via HTTP:

Se o document root apontasse para a raiz do projeto, arquivos sensíveis como .env, composer.json, database/ ou scripts internos poderiam ser expostos ou baixados caso alguma regra de bloqueio falhasse.

6. Artisan CLI
Executar php arquivo.php: Roda um script isolado no interpretador PHP, sem inicializar automaticamente todo o ciclo de vida, service container, configurações ou provedores da aplicação (a menos que você os importe manualmente).

Executar php artisan <comando>: Inicializa a aplicação Laravel (carregando .env, container, configurações e serviços) e executa comandos integrados ou personalizados com acesso a models, facades, filas, banco e utilitários de console ($this->info(), argumentos, opções).

7. O Arquivo .env.example
O .env real contém segredos locais e fica no .gitignore, enquanto o .env.example é versionado no Git como modelo das variáveis necessárias:

Mantê-lo atualizado evita que novos membros da equipe ou pipelines fiquem sem variáveis obrigatórias (como DB_DATABASE, REDIS_HOST ou chaves de integração) e reduz falhas silenciosas ao subir o projeto em uma nova máquina.

8. Motor de Templates Blade
{{ $variavel }}: Escapa automaticamente caracteres HTML especiais (htmlspecialchars com UTF-8), neutralizando payloads de Cross-Site Scripting (XSS) quando dados vindos do usuário ou banco são renderizados no HTML.

{!! $variavel !!}: Exibe o conteúdo sem escape (HTML bruto). Se $variavel contiver entrada não confiável ou maliciosa, abre vulnerabilidade direta de XSS; só deve ser usado com HTML confiável e previamente sanitizado.

9. Responsabilidade do Controller
Manter métodos de Controller curtos (até 20 linhas) e livres de SQL cru ou regras extensas preserva a clareza e a manutenibilidade:

O Controller deve validar/receber a requisição, delegar a um Service, Action, Model ou Repository e retornar a resposta HTTP/JSON/View.

SQL bruto e regras complexas no Controller dificultam testes unitários, duplicam lógica entre rotas/jobs/comandos e acoplam o domínio ao protocolo HTTP.

10. A Ferramenta Tinker
O php artisan tinker abre um REPL interativo conectado ao contexto da aplicação Laravel:

Permite testar eloquent models, consultas, helpers, config(...) e serviços em tempo real sem criar rotas ou arquivos temporários.

Economiza tempo em laboratório para inspecionar atributos, validar casts/acessores ou testar trechos curtos de lógica rapidamente.