<?php

declare(strict_types=1);

namespace ExerciciosSemana12;

use InvalidArgumentException;

/**
 * Roteador simples com suporte a parâmetros dinâmicos como {id}.
 */
final class RoteadorDinamico
{
    /** @var array<string, array<int, array{pattern: string, handler: callable}>> */
    private array $rotas = [];

    public function registrar(string $metodo, string $caminho, callable $handler): void
    {
        $metodoNormalizado = strtoupper($metodo);
        // Converte placeholders como {id} em grupos nomeados de expressão regular.
        $regex = preg_replace('#\{([a-zA-Z_][a-zA-Z0-9_]*)\}#', '(?P<$1>[^/]+)', $caminho);

        if ($regex === null) {
            throw new InvalidArgumentException('Padrão de rota inválido.');
        }

        $this->rotas[$metodoNormalizado][] = [
            'pattern' => '#^' . $regex . '$#',
            'handler' => $handler,
        ];
    }

    public function despachar(string $metodo, string $uri): void
    {
        $metodoNormalizado = strtoupper($metodo);
        $caminhoLimpo = parse_url($uri, PHP_URL_PATH) ?: '/';

        foreach ($this->rotas[$metodoNormalizado] ?? [] as $rota) {
            if (preg_match($rota['pattern'], $caminhoLimpo, $matches) === 1) {
                $parametros = array_filter(
                    $matches,
                    static fn (string|int $chave): bool => is_string($chave),
                    ARRAY_FILTER_USE_KEY
                );
                ($rota['handler'])($parametros);
                return;
            }
        }

        http_response_code(404);
        echo 'Rota não encontrada.';
    }
}

final class ProdutoRepositorioEx01
{
    /** @var array<int, array<string, mixed>> */
    private array $catalogo = [
        1 => ['id' => 1, 'nome' => 'Fresa de Metal Duro', 'categoria' => 'Usinagem'],
        2 => ['id' => 2, 'nome' => 'Sensor Indutivo M12', 'categoria' => 'Automação'],
    ];

    /** @return array<string, mixed>|null */
    public function buscarPorId(int $id): ?array
    {
        return $this->catalogo[$id] ?? null;
    }
}

final class ProdutoControllerEx01
{
    public function __construct(private readonly ProdutoRepositorioEx01 $repositorio)
    {
    }

    public function detalhar(int $id): void
    {
        $produto = $this->repositorio->buscarPorId($id);

        if ($produto === null) {
            http_response_code(404);
            echo 'Produto não localizado.';
            return;
        }

        header('Content-Type: text/plain; charset=utf-8');
        echo sprintf(
            "ID: %d | Nome: %s | Categoria: %s\n",
            (int) $produto['id'],
            (string) $produto['nome'],
            (string) $produto['categoria']
        );
    }
}

// Exemplo de execução local via CLI ou servidor embutido.
$roteador = new RoteadorDinamico();
$controller = new ProdutoControllerEx01(new ProdutoRepositorioEx01());

$roteador->registrar('GET', '/produtos/{id}', static function (array $params) use ($controller): void {
    $id = filter_var($params['id'] ?? null, FILTER_VALIDATE_INT);

    if ($id === false || $id <= 0) {
        http_response_code(400);
        echo 'Identificador inválido.';
        return;
    }

    $controller->detalhar($id);
});

if (PHP_SAPI === 'cli') {
    $roteador->despachar('GET', '/produtos/1');
    $roteador->despachar('GET', '/produtos/999');
} else {
    $roteador->despachar($_SERVER['REQUEST_METHOD'] ?? 'GET', $_SERVER['REQUEST_URI'] ?? '/');
}