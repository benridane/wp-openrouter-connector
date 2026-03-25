<?php

/**
 * PSR-4 autoloader for the OpenRouter AI Provider package.
 *
 * @since 0.1.0
 *
 * @package Openrouter\Connector
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	return;
}

spl_autoload_register(static function (string $class): void {
    $prefix = 'Openrouter\\Connector\\';
    $base_dir = __DIR__ . '/';

    $len = strlen($prefix);
    if (strncmp($class, $prefix, $len) !== 0) {
        return;
    }

    $relative_class = substr($class, $len);
    $file = $base_dir . str_replace('\\', '/', $relative_class) . '.php';

    if (file_exists($file)) {
        require $file;
    }
});
