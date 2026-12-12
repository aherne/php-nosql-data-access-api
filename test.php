<?php

$autoloadFolder = __DIR__;
while (!is_file($autoloadFolder . '/vendor/autoload.php')) {
    $parentFolder = dirname($autoloadFolder);
    if ($parentFolder === $autoloadFolder) {
        fwrite(STDERR, "Install test dependencies with Composer first.\n");
        exit(2);
    }
    $autoloadFolder = $parentFolder;
}
require_once $autoloadFolder . '/vendor/autoload.php';
if (
    extension_loaded(
        "apcu"
    ) && function_exists("apcu_enabled") && !apcu_enabled()
) {
    echo "ERROR: APCu is installed but disabled for CLI." . PHP_EOL;
    echo "Run: php -d apc.enable_cli=1 test.php" . PHP_EOL;
    exit(1);
}
$environment = null;
$servers = null;
$exitCode = 0;
try {
    $environment = new Test\Lucinda\NoSQL\Support\ServerEnvironment();
    $servers = new Test\Lucinda\NoSQL\Support\ServerConfiguration(
        __DIR__ . '/tests_config/unit-tests.xml'
    );
    new Lucinda\UnitTest\ConsoleController(
        "tests_config/unit-tests.xml",
        "local"
    );
} catch (\Throwable $e) {
    echo "ERROR: " . get_class($e) . PHP_EOL;
    if ($e->getMessage()) {
        echo "MESSAGE: " . $e->getMessage() . PHP_EOL;
    }
    echo "LOCATION: " . $e->getFile() . ":" . $e->getLine() . PHP_EOL;
    echo "TRACE: " . $e->getTraceAsString() . PHP_EOL;
    $exitCode = 1;
} finally {
    try {
        $servers?->restore();
    } finally {
        $environment?->close();
    }
}
exit($exitCode);
