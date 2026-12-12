<?php

namespace Lucinda\NoSQL;

/**
 * Implements a data source.
 */
interface DataSource
{
    /**
     * Gets driver associated to data source
     *
     * @return Driver Selected NoSQL backend identifier used to construct the
     * matching adapter
     */
    public function getDriver(): Driver;
}
