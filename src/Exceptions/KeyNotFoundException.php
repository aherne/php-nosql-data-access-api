<?php

namespace Lucinda\NoSQL\Exceptions;

/**
 * Exception thrown when a set/delete is performed on a key that doesn't exist.
 */
final class KeyNotFoundException extends \Exception
{
}
