<?php

namespace Test\Lucinda\NoSQL\Support;

use Lucinda\NoSQL\Exceptions\ConfigurationException;

/**
 * Supplies explicit test endpoints or owns disposable servers for one suite
 */
final class ServerEnvironment
{
    /** @var list<ServerProcess> Children created only for missing endpoints */
    private array $processes = [];

    /** @var array<string, string|false> Values restored after suite shutdown */
    private array $variables = [];

    /** Private directory containing only this suite's generated server files */
    private ?string $directory = null;

    /**
     * Prepares Redis and Memcached while preserving complete explicit settings
     *
     * @throws ConfigurationException If settings or server startup fail
     */
    public function __construct()
    {
        try {
            $this->configure('redis');
            $this->configure('memcached');
        } catch (\Throwable $error) {
            $this->close();
            throw $error;
        }
    }

    /**
     * Stops owned servers and restores environment values; safe to repeat
     */
    public function close(): void
    {
        foreach (array_reverse($this->processes) as $process) {
            $process->close();
        }
        $this->processes = [];
        foreach ($this->variables as $name => $value) {
            if ($value === false) {
                putenv($name);
            } else {
                putenv($name . '=' . $value);
            }
        }
        $this->variables = [];
        if ($this->directory !== null) {
            rmdir($this->directory);
            $this->directory = null;
        }
    }

    /**
     * Releases suite resources when the caller leaves scope without closing
     */
    public function __destruct()
    {
        $this->close();
    }

    /**
     * Preserves an explicit endpoint or publishes a newly owned child's port
     *
     * @param string $backend Backend whose host and port are being prepared
     * @throws ConfigurationException If settings or server startup fail
     */
    private function configure(string $backend): void
    {
        $prefix = 'PERSISTENCE_TEST_' . strtoupper($backend);
        $hostName = $prefix . '_HOST';
        $portName = $prefix . '_PORT';
        $host = getenv($hostName);
        $port = getenv($portName);
        $hasHost = $host !== false && $host !== '';
        $hasPort = $port !== false && $port !== '';
        if ($hasHost !== $hasPort) {
            throw new ConfigurationException(
                'Supply both ' . $hostName . ' and ' . $portName
                . ', or unset both for automatic disposable servers'
            );
        }
        if ($hasHost) {
            return;
        }
        $this->prepareDirectory();
        $process = new ServerProcess($backend, $this->directory);
        $this->processes[] = $process;
        $this->variables[$hostName] = $host;
        $this->variables[$portName] = $port;
        if (
            !putenv($hostName . '=127.0.0.1')
            || !putenv($portName . '=' . $process->getPort())
        ) {
            throw new ConfigurationException('Cannot set test endpoint values');
        }
    }

    /**
     * Creates a unique owned directory beneath the package's ignored runtime
     *
     * @throws ConfigurationException If test runtime storage is not writable
     */
    private function prepareDirectory(): void
    {
        if ($this->directory !== null) {
            return;
        }
        $root = __DIR__ . '/runtime';
        if (!is_dir($root) && !mkdir($root, 0700, true) && !is_dir($root)) {
            throw new ConfigurationException('Cannot create test runtime');
        }
        $directory = $root . '/servers-' . bin2hex(random_bytes(8));
        if (!mkdir($directory, 0700)) {
            throw new ConfigurationException(
                'Cannot create private test files'
            );
        }
        $this->directory = $directory;
    }
}
