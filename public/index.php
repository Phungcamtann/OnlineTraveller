<?php

declare(strict_types=1);

$app = require dirname(__DIR__) . '/bootstrap/app.php';

$request = new \Core\Request();

try {
    $app['router']->dispatch($request);
} catch (\Throwable $e) {
    http_response_code(500);

    $isDev = ($app['config']['app']['env'] ?? 'production') === 'development';

    $logFile = dirname(__DIR__) . '/storage/logs/app_errors.log';
    if (is_dir(dirname($logFile)) && is_writable(dirname($logFile))) {
        $logLine = sprintf(
            "[%s] %s: %s in %s:%d\n%s\n\n",
            date('Y-m-d H:i:s'),
            get_class($e),
            $e->getMessage(),
            $e->getFile(),
            $e->getLine(),
            $e->getTraceAsString()
        );
        @file_put_contents($logFile, $logLine, FILE_APPEND | LOCK_EX);
    } else {
        error_log($e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    }

    if ($request->isAjax()) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => false,
            'error' => $isDev ? $e->getMessage() : 'Đã xảy ra sự cố hệ thống. Vui lòng thử lại sau.',
            'code' => 500,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $errorMessage = $isDev ? ($e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine()) : null;

    $errorView = dirname(__DIR__) . '/app/views/errors/500.php';
    if (is_file($errorView)) {
        include $errorView;
        exit;
    }

    header('Content-Type: text/plain; charset=utf-8');
    echo $isDev ? ('500 Server Error: ' . $e->getMessage()) : '500 Server Error';
    exit;
}
