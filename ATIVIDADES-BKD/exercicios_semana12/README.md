Parte A: Questões Teóricas de Fixação
1. O Colapso do Código Espaguete
Misturar SQL, regras de validação e HTML no mesmo arquivo gera alto acoplamento e baixa coesão. Em um sistema corporativo:

Manutenção difícil: Uma alteração visual no layout pode exigir mexer perto de consultas SQL ou validações, aumentando o risco de regressões.

Duplicação de lógica: Validações ou consultas acabam copiadas em várias telas; quando uma regra muda, é fácil esquecer algum arquivo.

Baixa testabilidade: Não é possível testar regras de negócio ou acesso a dados de forma isolada sem subir o ambiente HTTP e renderizar HTML.

Escalabilidade limitada: Novas equipes, módulos ou canais (como uma API JSON) exigem reescrever ou duplicar fluxos presos à marcação HTML.

2. A Tríade MVC
Model: Representa os dados, o acesso ao banco/persistência e as regras de negócio e invariantes do domínio (ex.: cálculo de preços, validações de consistência de produto, consultas com PDO e prepared statements).

View: Responsável exclusivamente pela apresentação (HTML, templates ou saídas formatadas) a partir dos dados recebidos; não deve executar consultas SQL nem regras de negócio.

Controller: Atua como orquestrador entre a requisição HTTP e o Model/View: lê entradas da requisição, delega ao Model, escolhe a View ou resposta e envia os dados necessários.

3. O Papel do Composer
composer.json: Declara as dependências diretas do projeto, restrições de versão (ex.: ^11.0), metadados e mapeamentos de autoload (como PSR-4).

composer.lock: Registra o snapshot exato de todas as versões resolvidas (incluindo dependências transitivas), URLs/hashes e pacotes instalados, garantindo ambientes reproduzíveis entre desenvolvedores e produção.

Por que não versionar vendor/ no Git: A pasta vendor/ contém código de terceiros (muitas vezes grande e atualizado frequentemente), o que infla o histórico do repositório, gera conflitos desnecessários em pull requests e pode divergir da resolução exata do composer.lock (a instalação reproduzível é feita com composer install).

4. A Especificação PSR-4
O autoloader PSR-4 mapeia um prefixo de namespace a um diretório base (por exemplo, "App\\": "src/"). Ao solicitar a classe App\Controllers\ProdutoController:

Remove o prefixo App\, restando Controllers\ProdutoController.

Converte os separadores de namespace (\) em separadores de diretório (/).

Acrescenta a extensão .php ao final, chegando ao caminho relativo src/Controllers/ProdutoController.php a partir da raiz configurada.

5. Front Controller
Centralizar as requisições em public/index.php e manter src/, config/, logs/ ou vendor/ fora da raiz pública impede que o servidor web sirva ou execute diretamente arquivos internos caso ocorra falha de configuração ou acesso direto por URL. Apenas o ponto de entrada público é exposto, permitindo controle centralizado de roteamento, autenticação, middlewares, cabeçalhos e tratamento de erros.

6. Roteador HTTP
O roteador inspeciona o método HTTP da requisição (ex.: $_SERVER['REQUEST_METHOD'] — GET, POST, etc.) e a URI normalizada (sem a query string, ex.: /produtos), registrando e buscando rotas associadas a um par (método HTTP, padrão de rota). Assim, GET /produtos pode despachar para uma ação de listagem ou consulta, enquanto POST /produtos despacha para uma ação de criação ou alteração, mesmo compartilhando o mesmo caminho /produtos.

7. Injeção de Dados na View
No método renderizar(string $view, array $dados = []), extract($dados, EXTR_SKIP) transforma cada chave do array associativo $dados em uma variável local no escopo da função de renderização (por exemplo, ['produtos' => $lista] cria $produtos). Ao incluir o arquivo da View dentro desse escopo, o template acessa diretamente $produtos sem depender de variáveis globais. Usar EXTR_SKIP evita que chaves em $dados sobrescrevam variáveis locais já existentes.

8. Segurança contra XSS nas Views
Dados vindos de usuários, banco de dados ou parâmetros da URL podem conter trechos como <script> ou atributos HTML maliciosos (Cross-Site Scripting — XSS). Envolver saídas dinâmicas com htmlspecialchars($valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') converte caracteres especiais (&, <, >, ", ') em entidades HTML seguras para que o navegador os exiba como texto, e não como código executável.

9. Single Responsibility no Controller
Um Controller deve coordenar o fluxo HTTP, não gerenciar conexões de banco nem montar SQL concatenado:

SQL concatenado com variáveis abre brecha para SQL Injection; prepared statements devem encapsular o acesso a dados no Model.

Instanciar new PDO() ou escrever SQL no Controller mistura responsabilidades de infraestrutura/persistência com controle de fluxo, dificultando reutilização em CLI/APIs, troca de banco ou testes unitários com mocks/repositórios.

10. Transição para o Framework Laravel
Os fundamentos do MVC artesanal correspondem diretamente à arquitetura do Laravel 11:

Front Controller (public/index.php): Ponto único de entrada da aplicação.

Autoloading PSR-4 e Composer: Uso do Composer com App\ mapeado para app/ via PSR-4.

Roteamento HTTP e parâmetros dinâmicos: Rotas por verbo HTTP (Route::get, Route::post) com segmentos dinâmicos (ex.: /produtos/{id}).

Middlewares: Camadas de interceptação antes ou depois do despacho da rota (como logging, autenticação e headers).

Controllers, Models e Views (Blade): Separação entre controladores, modelos de domínio/dados (como Eloquent) e templates/respostas HTTP ou JSON.