<?php

namespace Lucinda\NoSQL;

use Lucinda\NoSQL\Exceptions\ConfigurationException;

/**
 * Encapsulates operations to use on a NoSQL data source that requires a third
 * party server installed
 */
abstract class ServerDataSource
{
    /**
     * Server definitions available for named connection selection
     *
     * @var array<string,int>
     */
    private array $servers = array();
    /**
     * Request timeout in milliseconds
     */
    private int $timeout;
    /**
     * Whether the driver should reuse a persistent server connection
     */
    private bool $persistent = false;

    /**
     * ServerDataSource constructor.
     *
     * @param \SimpleXMLElement $databaseInfo XML element containing the
     * selected connection settings
     * @throws ConfigurationException If required settings or dependencies are
     * missing or invalid
     */
    public function __construct(\SimpleXMLElement $databaseInfo)
    {
        // set host and ports
        $temp = (string) $databaseInfo["host"];
        if (!$temp) {
            throw new ConfigurationException(
                "Attribute 'host' is mandatory for 'server' tag"
            );
        }
        $hosts = explode(",", $temp);
        foreach ($hosts as $hostAndPort) {
            $hostAndPort = trim($hostAndPort);
            $position = strpos($hostAndPort, ":");
            if ($position !== false) {
                $this->servers[substr(
                    $hostAndPort,
                    0,
                    $position
                )] = (int) substr($hostAndPort, $position + 1);
            } else {
                $this->servers[$hostAndPort] = $this->getDefaultPort();
            }
        }

        // set timeout
        $this->timeout = (int) $databaseInfo["timeout"];

        // set persistent
        $this->persistent = (bool)((string)$databaseInfo["persistent"]);
    }

    /**
     * Gets server host:port combinations to connect to
     *
     * @return array<string, int> Server definitions available for named
     * connection selection
     */
    public function getServers(): array
    {
        return $this->servers;
    }

    /**
     * Gets operations timeout.
     *
     * @return integer Request timeout in milliseconds
     */
    public function getTimeout(): int
    {
        return $this->timeout;
    }

    /**
     * Checks if client wanted connections to be persistent.
     *
     * @return boolean Whether the driver should reuse a persistent server
     * connection
     */
    public function isPersistent(): bool
    {
        return $this->persistent;
    }

    /**
     * Gets default port specific to no-sql vendor.
     *
     * @return integer Port used when the connection configuration omits a port
     */
    abstract protected function getDefaultPort(): int;
}
