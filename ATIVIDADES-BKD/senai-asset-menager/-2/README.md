Parte A: Questões Teóricas de Fixação
1. Semântica RESTful
Requisições GET devem ser seguras e somente leitura; não devem alterar o estado do servidor nem excluir registros. Se uma exclusão ocorrer via GET (por exemplo, /clientes/5/excluir), robôs de busca, crawlers, mecanismos de pré-carregamento (prefetch) ou extensões de navegador podem acessar esses links automaticamente e apagar dados reais sem ação intencional do usuário.

2. Idempotência
Idempotência significa que executar a mesma requisição uma ou várias vezes produz o mesmo estado final no recurso do servidor:

PUT é idempotente: Substitui ou atualiza o recurso identificado pela URI com o estado enviado. Repetir o mesmo PUT mantém o recurso no mesmo estado esperado.

POST não é idempotente: Geralmente cria um novo recurso ou dispara um processamento novo a cada chamada; repetir o mesmo POST pode gerar registros duplicados (como dois pedidos ou dois clientes idênticos).

3. Resource Controllers
O comando php artisan make:controller ClienteController --resource gera 7 ações canônicas:

index: Lista os recursos (ex.: coleção paginada ou tabela de clientes).

create: Exibe o formulário HTML para criar um novo recurso.

store: Valida e persiste o novo recurso enviado (geralmente via POST).

show: Exibe os detalhes de um recurso específico identificado pelo parâmetro.

edit: Exibe o formulário HTML para editar um recurso existente.

update: Valida e atualiza um recurso existente no banco (via PUT ou PATCH).

destroy: Remove um recurso existente (via DELETE).

4. Injeção de Dependências
O Service Container do Laravel inspeciona os parâmetros tipados do método do controller via Reflection de PHP. Ao encontrar Illuminate\Http\Request $request, ele resolve e injeta automaticamente a instância da requisição HTTP atual do ciclo da aplicação, sem exigir new Request() manual.

5. Method Spoofing
Formulários HTML nativos (<form method="...">) só suportam GET e POST. O Laravel contorna essa limitação enviando o formulário via POST e incluindo um campo oculto _method com o verbo desejado (gerado pela diretiva Blade @method('PUT') ou @method('DELETE')). No pipeline HTTP, o Laravel lê _method e trata a requisição como PUT ou DELETE.

6. Ataques CSRF
Cross-Site Request Forgery (CSRF) ocorre quando um site malicioso induz o navegador de um usuário autenticado a enviar uma requisição indesejada para uma aplicação onde o usuário já possui sessão ativa. A diretiva @csrf gera um token criptográfico aleatório vinculado à sessão do usuário; o middleware de verificação rejeita requisições que não enviam o token válido correspondente.

7. Constraints de Rota
Restrições como whereNumber('id') ou whereAlphaNumeric('codigo') exigem que o segmento da URL siga o padrão definido antes de casar a rota. Quando o formato é violado, a rota não corresponde ao padrão e o Laravel retorna HTTP 404 Not Found (a menos que outra rota compatível exista).

8. Rotas Nomeadas
Usar route('clientes.show', $id) em vez de URLs literais oferece benefícios importantes em sistemas corporativos:

Manutenção centralizada: Se o prefixo ou o caminho da URL mudar na definição de rotas, todas as views e links gerados por route() acompanham automaticamente sem busca e substituição manual.

Prevenção de erros de digitação e validação de parâmetros: Garante nomes consistentes de rotas e facilita o encadeamento de parâmetros ou query strings de forma padronizada.

9. Single Responsibility no Controller
Manter a validação enxuta (ou delegada a um Form Request) ajuda o método do controller a permanecer abaixo de 20 linhas, legível e focado em orquestrar a requisição e a resposta. Extrair regras complexas ou consultas para Form Requests, Services ou Models evita controladores inflados e facilita a manutenção e os testes.

10. A Ferramenta Tinker
O comando php artisan route:list exibe todas as rotas registradas na aplicação (método HTTP, URI, nome, action/controller e middlewares), com filtros como --path, --method ou --except-vendor. Isso ajuda equipes de backend, frontend e QA a auditar permissões/middlewares, conferir nomes de rotas e manter a documentação alinhada com as rotas reais do código.