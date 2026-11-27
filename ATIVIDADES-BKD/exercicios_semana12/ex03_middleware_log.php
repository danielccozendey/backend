<?php

declare(strict_types=1);

namespace ExerciciosSemana12;

use DateTimeImmutable;

/**
 * Middleware simples para registrar acessos HTTP em arquivo de log.
 */
final class MiddlewareLogAcesso
{
    public function __construct(private readonly string $caminhoArquivoLog)
    {
    }

    /** @param array<string, mixed> $servidor */
    public function registrarAcesso(array $servidor): void
    {
        $diretorio = dirname($this->caminhoArquivoLog);
        if (!is_dir($diretorio)) {
            mkdir($diretorio, 0775, true);
        }

        $dataHora = (new DateTimeImmutable('now'))->format('Y-m-d H:i:s');
        $ip = (string) ($servidor['REMOTE_ADDR'] ?? '0.0.0.0');
        $metodo = strtoupper((string) ($servidor['REQUEST_METHOD'] ?? 'CLI'));
        $uri = (string) ($servidor['REQUEST_URI'] ?? '/');

        $linha = sprintf("[%s] IP: %s | %s %s\n", $dataHora, $ip, $metodo, $uri);
        file_put_contents($this->caminhoArquivoLog, $linha, FILE_APPEND | LOCK_EX);
    }
}

final class RoteadorComMiddleware
{
    /** @var array<string, callable> */
    private array $rotas = [];

    public function __construct(private readonly MiddlewareLogAcesso $middlewareLog)
    {
    }

    public function registrar(string $metodo, string $caminho, callable $handler): void
    {
        $chave = strtoupper($metodo) . ' ' . $caminho;
        $this->rotas[$chave] = $handler;
    }

    /** @param array<string, mixed> $servidor */
    public function despachar(array $servidor): void
    {
        // Executa o interceptador antes de despachar a rota para o controller.
        $this->middlewareLog->registrarAcesso($servidor);

        $metodo = strtoupper((string) ($servidor['REQUEST_METHOD'] ?? 'GET'));
        $uri = parse_url((string) ($servidor['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/';
        $handler = $this->rotas[$metodo . ' ' . $uri] ?? null;

        if ($handler === null) {
            http_response_code(404);
            echo 'Rota não encontrada.';
            return;
        }

        $handler();
    }
}

$logFile = __DIR__ . '/../logs/acessos.log';
$roteador = new RoteadorComMiddleware(new MiddlewareLogAcesso($logFile));

$roteador->registrar('GET', '/produtos', static function (): void {
    echo 'Listagem de produtos executada.';
});

$ambienteSimulado = $_SERVER;
if (PHP_SAPI === 'cli') {
    $ambienteSimulado['REMOTE_ADDR'] = '127.0.0.1';
    $ambienteSimulado['REQUEST_METHOD'] = 'GET';
    $ambienteSimulado['REQUEST_URI'] = '/produtos';
}

$roteador->despachar($ambienteSimulado);