<?php

namespace Tests\Feature;

use App\Support\RetryingMySqlConnector;
use Carbon\CarbonInterval;
use Illuminate\Support\Sleep;
use PDO;
use PDOException;
use Tests\TestCase;

/** A MySQL connection refused for its rate is tried again (docs/11-deployment.md, part 12.8, D-526). */
class RetryingMySqlConnectorTest extends TestCase
{
    private const REFUSED = 'SQLSTATE[HY000] [2002] Operation not permitted';

    protected function setUp(): void
    {
        parent::setUp();
        Sleep::fake();
    }

    /** A connector whose first tries fail with these messages; then it connects. */
    private function connector(array $failures): RetryingMySqlConnector
    {
        return new class($failures) extends RetryingMySqlConnector
        {
            public int $tries = 0;

            public function __construct(private array $failures) {}

            protected function createPdoConnection($dsn, $username, #[\SensitiveParameter] $password, $options)
            {
                $this->tries++;
                if ($message = array_shift($this->failures)) {
                    throw new PDOException($message);
                }

                return new PDO('sqlite::memory:');
            }
        };
    }

    public function test_a_refused_connection_waits_less_than_a_second_and_tries_again(): void
    {
        $connector = $this->connector([self::REFUSED, self::REFUSED]);

        $this->assertInstanceOf(PDO::class, $connector->createConnection('mysql:', [], []));
        $this->assertSame(3, $connector->tries);
        Sleep::assertSleptTimes(2);
        Sleep::assertSlept(fn (CarbonInterval $wait) => $wait->totalMilliseconds >= 150 && $wait->totalMilliseconds < 1000, 2);
    }

    public function test_it_gives_up_after_the_last_try(): void
    {
        $connector = $this->connector(array_fill(0, 20, self::REFUSED));

        try {
            $connector->createConnection('mysql:', [], []);
            $this->fail('the error is thrown');
        } catch (PDOException $e) {
            $this->assertSame(self::REFUSED, $e->getMessage());
        }
        $this->assertSame(count(RetryingMySqlConnector::WAITS) + 1, $connector->tries);
    }

    public function test_any_other_error_is_thrown_at_once(): void
    {
        $connector = $this->connector(["SQLSTATE[HY000] [1049] Unknown database 'x'"]);

        try {
            $connector->createConnection('mysql:', [], []);
            $this->fail('the error is thrown');
        } catch (PDOException $e) {
            $this->assertStringContainsString('Unknown database', $e->getMessage());
        }
        $this->assertSame(1, $connector->tries);
        Sleep::assertNeverSlept();
    }

    public function test_the_store_connects_to_mysql_with_it(): void
    {
        $this->assertInstanceOf(RetryingMySqlConnector::class, $this->app->make('db.factory')->createConnector(['driver' => 'mysql']));
    }
}
