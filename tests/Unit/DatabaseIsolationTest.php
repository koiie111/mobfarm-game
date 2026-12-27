<?php
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../inc/db.php';

final class DatabaseIsolationTest extends TestCase
{
    public function testChangingEnvironmentCannotSelectPrimaryDatabase(): void
    {
        $previous = getenv('DB_NAME');
        putenv('DB_NAME=kolhoz');
        try {
            $this->expectException(LogicException::class);
            db_connect(TEST_DB_HOST, TEST_DB_USER, TEST_DB_PASSWORD, TEST_DB_NAME);
        } finally {
            putenv('DB_NAME=' . $previous);
        }
    }

    public function testDbHelpersSelectOnlyAnonymousFixtureDatabase(): void
    {
        // Проверка до подключения: ошибочное окружение не должно вести к записи в основную БД.
        $this->assertSame(TEST_DB_NAME, getenv('DB_NAME'));
        $this->assertNotFalse(db_connect(TEST_DB_HOST, TEST_DB_USER, TEST_DB_PASSWORD, TEST_DB_NAME));
        $this->assertSame(TEST_DB_NAME, db_val('SELECT DATABASE()'));
    }
}
