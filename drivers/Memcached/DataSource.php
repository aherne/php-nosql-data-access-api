<?php

namespace Lucinda\NoSQL\Vendor\Memcached;

/**
 * Encapsulates a data source to use for memcached connections via memcached
 * driver.
 */
final class DataSource extends \Lucinda\NoSQL\ServerDataSource implements \Lucinda\NoSQL\DataSource
{
    /**
     * Gets default port specific to no-sql vendor.
     *
     * @return integer Port used when the connection configuration omits a port
     */
    protected function getDefaultPort(): int
    {
        return 11211;
    }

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
