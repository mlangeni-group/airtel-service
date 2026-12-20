<?php

declare(strict_types=1);

$autoload = dirname(__DIR__) . '/vendor/autoload.php';

if (!is_file($autoload)) {
    $fallback = dirname(__DIR__, 3) . '/testing/app/vendor/autoload.php';
    if (is_file($fallback)) {
        require $fallback;
    } else {
        throw new RuntimeException('Composer autoloader not found. Run composer install.');
    }
} else {
    require $autoload;
}

// Load framework helper functions (app, config, resolve, etc.)
$helpers = dirname(__DIR__, 3) . '/build/airtel-service/vendor/machinjiri/framework/src/Machinjiri/Core/Artisans/Helpers/helpers.php';
if (is_file($helpers)) {
    require $helpers;
}

// Autoload test classes
spl_autoload_register(function (string $class): void {
    $prefix = 'Machinjiri\\Tests\\Airtel\\';
    if (str_starts_with($class, $prefix)) {
        $relative = str_replace('\\', DIRECTORY_SEPARATOR, substr($class, strlen($prefix)));
        $file = __DIR__ . DIRECTORY_SEPARATOR . $relative . '.php';
        if (is_file($file)) {
            require $file;
        }
    }
});
