<?php

declare(strict_types=1);

namespace AgenDAV\Tests\Davyro;

use AgenDAV\DB\Migrations\Version20261026000000;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;

final class SessionLifetimeMigrationContractTest extends TestCase
{
    private ?Connection $db = null;
    private bool $created = false;

    protected function tearDown(): void
    {
        if ($this->created) {
            $this->db->executeStatement('DROP TABLE sessions');
        }
        $this->db?->close();
    }

    /** @dataProvider legacyColumns */
    public function testMigrationPreservesSessionsAndIsIdempotent(string $column, bool $indexed): void
    {
        $dsn = getenv('DAVYRO_BAIKAL_CONTRACT_DSN');
        if (!$dsn) {
            self::markTestSkipped('Requires the isolated MariaDB contract database');
        }
        self::assertSame(1, preg_match('/^mysql:host=([^;]+);dbname=([^;]+);charset=utf8mb4$/', $dsn, $parts));
        self::assertSame('davyro_baikal_contract_test', $parts[2]);
        self::assertSame($parts[2], getenv('DAVYRO_BAIKAL_CONTRACT_DATABASE'));
        $this->db = DriverManager::getConnection([
            'driver' => 'pdo_mysql', 'host' => $parts[1], 'dbname' => $parts[2],
            'user' => getenv('DAVYRO_BAIKAL_CONTRACT_USER'),
            'password' => getenv('DAVYRO_BAIKAL_CONTRACT_PASSWORD'),
        ]);
        self::assertFalse($this->db->createSchemaManager()->tablesExist(['sessions']), 'Never overwrite an existing sessions table');
        $this->db->executeStatement('CREATE TABLE sessions (sess_id VARCHAR(128) PRIMARY KEY, sess_data BLOB NOT NULL, sess_lifetime '.$column.')');
        $this->created = true;
        $this->db->executeStatement("INSERT INTO sessions VALUES ('existing-session', 'retained', 123)");
        if ($indexed) {
            $this->db->executeStatement('CREATE INDEX custom_lifetime_index ON sessions (sess_lifetime)');
        }

        $this->migrate();
        self::assertSame('retained', $this->db->fetchOne("SELECT sess_data FROM sessions WHERE sess_id = 'existing-session'"));
        $this->db->executeStatement('UPDATE sessions SET sess_lifetime = 4000000000');
        self::assertSame('4000000000', (string) $this->db->fetchOne('SELECT sess_lifetime FROM sessions'));
        $indexes = $this->db->createSchemaManager()->listTableIndexes('sessions');
        self::assertCount(2, $indexes);
        $this->migrate();
        self::assertCount(2, $this->db->createSchemaManager()->listTableIndexes('sessions'));
        self::assertSame('4000000000', (string) $this->db->fetchOne('SELECT sess_lifetime FROM sessions'));
    }

    public static function legacyColumns(): array
    {
        return [
            ['MEDIUMINT NULL', false],
            ['INT NOT NULL DEFAULT 0', false],
            ['INT UNSIGNED NOT NULL DEFAULT 0', true],
            ['BIGINT NOT NULL DEFAULT 0', false],
        ];
    }

    private function migrate(): void
    {
        $manager = $this->db->createSchemaManager();
        $before = $manager->introspectSchema();
        $after = clone $before;
        $migration = new Version20261026000000($this->db, new NullLogger());
        $migration->up($after);
        foreach ($migration->getSql() as $query) {
            $this->db->executeStatement($query->getStatement(), $query->getParameters(), $query->getTypes());
        }
        $diff = $manager->createComparator()->compareSchemas($before, $after);
        foreach ($this->db->getDatabasePlatform()->getAlterSchemaSQL($diff) as $sql) {
            $this->db->executeStatement($sql);
        }
    }
}
