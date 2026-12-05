<?php

namespace App\Libraries;

use App\Models\SystemErrorModel;
use CodeIgniter\Debug\ExceptionHandler;
use CodeIgniter\Debug\ExceptionHandlerInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Exceptions as ExceptionsConfig;
use Throwable;

class SystemExceptionHandler implements ExceptionHandlerInterface
{
    private ExceptionHandler $defaultHandler;
    private ExceptionsConfig $config;

    public function __construct(ExceptionsConfig $config)
    {
        $this->config = $config;
        $this->defaultHandler = new ExceptionHandler($config);
    }

    public function handle(
        Throwable $exception,
        RequestInterface $request,
        ResponseInterface $response,
        int $statusCode,
        int $exitCode
    ): void {
        $uriPath = '';
        try {
            $uriPath = (string) $request->getUri()->getPath();
        } catch (Throwable $e) {
            $uriPath = (string) ($_SERVER['REQUEST_URI'] ?? '');
        }
        $isStaticUploadMiss = in_array($statusCode, [400, 404], true)
            && preg_match('#(?:^|/)uploads/.*\.(?:jpe?g|png|gif|webp|svg|ico)(?:\?|$)#i', $uriPath);

        if (!in_array($statusCode, $this->config->ignoreCodes, true) && !$isStaticUploadMiss) {
            SystemErrorModel::captureException($exception, $statusCode);
            SystemErrorModel::flush();
        }

        $this->defaultHandler->handle($exception, $request, $response, $statusCode, $exitCode);
    }
}
