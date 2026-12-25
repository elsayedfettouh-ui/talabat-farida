<?php

namespace App\Support;

use Illuminate\Database\Connectors\MySqlConnector;
use Illuminate\Support\Sleep;
use Throwable;

/**
 * Connects to MySQL, and tries again when the host refuses the connection for its rate: Hostinger lets the
 * whole plan open 20 new ones a second (docs/11-deployment.md, part 12.8, D-526). Nothing has been written
 * yet at that point, so waiting and trying again is safe. Any other error is left to the framework.
 */
class RetryingMySqlConnector extends MySqlConnector
{
    /** The longest wait before each new try, in milliseconds. */
    public const WAITS = [300, 600, 900, 900];

    private const REFUSED = '[2002] Operation not permitted';

    public function createConnection($dsn, #[\SensitiveParameter] array $config, array $options)
    {
        foreach (self::WAITS as $wait) {
            try {
                return parent::createConnection($dsn, $config, $options);
            } catch (Throwable $e) {
                if (! str_contains($e->getMessage(), self::REFUSED)) {
                    throw $e;
                }
                // Not all visitors at the same moment again.
                Sleep::for(random_int(intdiv($wait, 2), $wait))->milliseconds();
            }
        }

        return parent::createConnection($dsn, $config, $options);
    }
}
