<?php

namespace Test\Lucinda\NoSQL\Support;

use Lucinda\NoSQL\Exceptions\ConfigurationException;

/**
 * Maps explicitly isolated test endpoints and restores optional runner XML
 */
final class ServerConfiguration
{
    /** Test configuration temporarily pointed at the isolated Redis endpoint */
    private ?string $path;

    /** Original XML restored when the suite releases this configuration */
    private ?string $original = null;

    /**
     * Optionally installs private endpoint settings for factory tests
     *
     * @param string|null $path Test XML file, or null for a server definition
     * @throws ConfigurationException If isolated endpoint settings are absent
     */
    public function __construct(?string $path = null)
    {
        $this->path = $path;
        if ($path === null) {
            return;
        }
        $this->original = file_get_contents($path);
        $xml = new \SimpleXMLElement($this->original);
        $server = $this->getServer('redis');
        $xml->nosql->server['host'] = (string) $server['host'];
        $xml->nosql->server['port'] = (string) $server['port'];
        file_put_contents($path, $xml->asXML());
    }

    /**
     * Builds one driver definition without using application defaults
     *
     * @param string $driver Backend selected by the driver test
     * @return \SimpleXMLElement Explicit server settings
     * @throws ConfigurationException If private endpoint settings are absent
     */
    public function getServer(string $driver): \SimpleXMLElement
    {
        $backend = $driver === 'memcached' ? 'MEMCACHED' : 'REDIS';
        $prefix = 'PERSISTENCE_TEST_' . $backend;
        $host = getenv($prefix . '_HOST');
        $port = getenv($prefix . '_PORT');
        if (!$host || !$port) {
            throw new ConfigurationException(
                'Supply isolated test endpoints through ' . $prefix
                . '_HOST and ' . $prefix . '_PORT'
            );
        }
        $xml = new \SimpleXMLElement('<server/>');
        $xml['driver'] = $driver;
        $xml['host'] = $host . ':' . $port;
        $xml['port'] = $port;
        return $xml;
    }

    /**
     * Restores the runner configuration after all driver scenarios finish
     */
    public function restore(): void
    {
        if ($this->path !== null && $this->original !== null) {
            file_put_contents($this->path, $this->original);
            $this->original = null;
        }
    }

    /**
     * Restores XML retained when the calling suite leaves scope
     */
    public function __destruct()
    {
        $this->restore();
    }
}
