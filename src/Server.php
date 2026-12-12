<?php

namespace Lucinda\NoSQL;

use Lucinda\NoSQL\Exceptions\ConfigurationException;
use Lucinda\NoSQL\Exceptions\ConnectionException;

/**
 * Defines connection operations to a NoSQL server
 */
interface Server
{
    /**
     * Connects to nosql provider
     *
     * @param DataSource $dataSource Connection settings for the selected server
     * @throws ConfigurationException If developer misconfigures data source.
     * @throws ConnectionException If connection to database server fails.
     */
    public function connect(DataSource $dataSource): void;

    /**
     * Disconnects from nosql provider
     */
    public function disconnect(): void;
}
