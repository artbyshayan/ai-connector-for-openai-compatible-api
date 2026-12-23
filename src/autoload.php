<?php

/**
 * PSR-4 autoloader for the AI Connector for OpenAI Compatible API package.
 *
 * @package NojanStudio\OpenAiCompatibleAiConnector
 */

declare(strict_types=1);

if (!defined('ABSPATH')) {
    return;
}

spl_autoload_register(static function (string $class): void {
    $prefix = 'NojanStudio\\OpenAiCompatibleAiConnector\\';
    $baseDir = __DIR__ . '/';

    $len = strlen($prefix);

    if (strncmp($class, $prefix, $len) !== 0) {
        return;
    }

    $relativeClass = substr($class, $len);
    $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';

    if (file_exists($file)) {
        require $file;
    }
});
