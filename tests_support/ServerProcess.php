<?php

namespace Test\Lucinda\NoSQL\Support;

use Lucinda\NoSQL\Exceptions\ConfigurationException;

/**
 * Owns one disposable loopback server and removes its log after shutdown
 */
final class ServerProcess
{
    /** Backend whose native executable supplies the disposable server */
    private string $backend;

    /** Ephemeral TCP port whose responding process must match the child PID */
    private int $port;

    /** Log owned exclusively by this child in the suite's private directory */
    private string $logPath;

    /** @var resource|null Child process retained until explicit shutdown */
    private mixed $process = null;

    /**
     * Starts one server and verifies its identity before exposing its port
     *
     * @param string $backend Redis or Memcached backend identifier
     * @param string $directory Private runtime directory owned by the suite
     * @throws ConfigurationException If the server cannot be started
     */
    public function __construct(string $backend, string $directory)
    {
        $this->backend = $backend;
        $this->port = $this->reservePort();
        $this->logPath = $directory . '/' . $backend . '.log';
        try {
            $this->start($directory);
        } catch (\Throwable $error) {
            $this->close();
            throw $error;
        }
    }

    /**
     * Gets the verified loopback port of this suite's child process
     *
     * @return int TCP port used only by the disposable server
     */
    public function getPort(): int
    {
        return $this->port;
    }

    /**
     * Stops only the owned child and removes its log; repeated calls are safe
     */
    public function close(): void
    {
        if (is_resource($this->process)) {
            $status = proc_get_status($this->process);
            if ($status['running']) {
                proc_terminate($this->process);
                $deadline = microtime(true) + 1;
                do {
                    usleep(20000);
                    $status = proc_get_status($this->process);
                } while ($status['running'] && microtime(true) < $deadline);
                if ($status['running']) {
                    proc_terminate($this->process, 9);
                }
            }
            proc_close($this->process);
            $this->process = null;
        }
        if (is_file($this->logPath)) {
            unlink($this->logPath);
        }
    }

    /**
     * Releases a child retained when the calling suite leaves its scope
     */
    public function __destruct()
    {
        $this->close();
    }

    /**
     * Selects an unused loopback port; startup later verifies process identity
     *
     * @return int Ephemeral TCP port assigned by the operating system
     * @throws ConfigurationException If no local listener can be created
     */
    private function reservePort(): int
    {
        $socket = @stream_socket_server('tcp://127.0.0.1:0', $code, $message);
        if ($socket === false) {
            throw new ConfigurationException(
                'Cannot reserve a private test port: ' . $message
            );
        }
        $address = stream_socket_get_name($socket, false);
        fclose($socket);
        return (int) substr($address, strrpos($address, ':') + 1);
    }

    /**
     * Launches the executable directly and waits for the owned server's PID
     *
     * @param string $directory Private directory for Redis runtime files
     * @throws ConfigurationException If the executable fails or times out
     */
    private function start(string $directory): void
    {
        $command = $this->getCommand($directory);
        $process = @proc_open(
            $command,
            [
                0 => ['pipe', 'r'],
                1 => ['file', $this->logPath, 'a'],
                2 => ['file', $this->logPath, 'a']
            ],
            $pipes,
            $directory,
            null,
            ['bypass_shell' => true]
        );
        if (is_resource($process)) {
            $this->process = $process;
            fclose($pipes[0]);
            $deadline = microtime(true) + 5;
            do {
                $status = proc_get_status($process);
                if (!$status['running']) {
                    break;
                }
                if ($this->isReady($status['pid'])) {
                    return;
                }
                usleep(20000);
            } while (microtime(true) < $deadline);
        }
        $details = '';
        if (is_file($this->logPath)) {
            $details = trim(file_get_contents($this->logPath));
        }
        throw new ConfigurationException(
            'Cannot start disposable ' . $this->backend . ' server. Install '
            . $command[0] . ' or supply PERSISTENCE_TEST_'
            . strtoupper($this->backend) . '_HOST and _PORT. '
            . substr($details, 0, 500)
        );
    }

    /**
     * Builds foreground commands without loading system service configuration
     *
     * @param string $directory Private Redis working directory
     * @return list<string> Executable and separate command arguments
     */
    private function getCommand(string $directory): array
    {
        if ($this->backend === 'redis') {
            return [
                'redis-server', '--bind', '127.0.0.1',
                '--port', (string) $this->port, '--save', '',
                '--appendonly', 'no', '--dir', $directory
            ];
        }
        $command = [
            'memcached', '-l', '127.0.0.1', '-p', (string) $this->port,
            '-U', '0', '-m', '16'
        ];
        if (function_exists('posix_geteuid') && posix_geteuid() === 0) {
            $command[] = '-u';
            $command[] = 'root';
        }
        return $command;
    }

    /**
     * Probes server metadata so a port race cannot select an unrelated service
     *
     * @param int $pid Process identifier returned by proc_open
     * @return bool Whether the responding server belongs to the owned child
     */
    private function isReady(int $pid): bool
    {
        $socket = @stream_socket_client(
            'tcp://127.0.0.1:' . $this->port,
            $code,
            $message,
            0.05
        );
        if ($socket === false) {
            return false;
        }
        stream_set_timeout($socket, 0, 100000);
        $command = "stats\r\n";
        $expected = 'STAT pid ' . $pid;
        if ($this->backend === 'redis') {
            $command = "INFO server\r\n";
            $expected = 'process_id:' . $pid;
        }
        fwrite($socket, $command);
        $matched = false;
        while (($line = fgets($socket)) !== false) {
            if (trim($line) === $expected) {
                $matched = true;
                break;
            }
            if ($line === "END\r\n") {
                break;
            }
        }
        fclose($socket);
        return $matched;
    }
}
