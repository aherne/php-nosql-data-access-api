<?php

namespace Lucinda\NoSQL\Vendor\Valkey;

/**
 * Encapsulates a data source to use for Valkey connections.
 */
final class DataSource extends \Lucinda\NoSQL\Vendor\Redis\DataSource
{
    /**
     * Gets driver associated to data source
     *
     * @return Driver Selected NoSQL backend identifier used to construct the
     * matching adapter
     */
    public function getDriver(): \Lucinda\NoSQL\Driver
    {
        return new Driver();
    }
}
