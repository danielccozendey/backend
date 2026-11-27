<?php

declare(strict_types=1);

namespace ExerciciosSemana12;

use RuntimeException;

/**
 * Controller base com suporte a respostas JSON padronizadas.
 */
abstract class BaseApiController
{
    /** @param array<mixed> $dados */
    protected function renderizarJson(array $dados, int $status = 200): void
    {
        if (!headers_sent()) {
            header('Content-Type: application/json; charset=utf-8');
        }

        http_response_code($status);
        $json = json_encode($dados, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

        if ($json === false) {
            throw new RuntimeException('Falha ao serializar resposta JSON.');
        }

        echo $json;
    }
}

final class ProdutoApiController extends BaseApiController
{
    /** @param array<int, array<string, mixed>> $produtos */
    public function __construct(private readonly array $produtos)
    {
    }

    public function listar(): void
    {
        $this->renderizarJson([
            'sucesso' => true,
            'total' => count($this->produtos),
            'dados' => $this->produtos,
        ], 200);
    }
}

$catalogo = [
    ['id' => 1, 'nome' => 'Pastilha de Corte', 'categoria' => 'Usinagem'],
    ['id' => 2, 'nome' => 'Válvula Proporcional', 'categoria' => 'Hidráulica'],
];

$rotaSolicitada = parse_url($_SERVER['REQUEST_URI'] ?? '/api/produtos', PHP_URL_PATH) ?: '/api/produtos';
$metodoSolicitado = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

if ($metodoSolicitado === 'GET' && $rotaSolicitada === '/api/produtos') {
    (new ProdutoApiController($catalogo))->listar();
} else {
    http_response_code(404);
}