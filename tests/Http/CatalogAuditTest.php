<?php

final class CatalogAuditTest extends HttpTestCase
{
    public function testAuditDistinguishesCatalogCandidatesFromDescriptionErrors(): void
    {
        self::resetDb();
        [$status, $output] = $this->audit();
        self::assertSame(0, $status, $output);
        foreach (['tree', 'pet', 'plant', 'plant2', 'plant_sh'] as $kind) {
            self::assertMatchesRegularExpression('/kolhoz_'.$kind.': проверено [1-9]/', $output);
        }

        $this->dbExec("UPDATE kolhoz_tree SET rating='8000' WHERE id=8");
        [$status, $output] = $this->audit();
        self::assertSame(1, $status);
        self::assertStringContainsString('kolhoz_tree #8, rating, ожидается 80000', $output);
        self::assertSame('8000', (string)$this->dbValue('SELECT rating FROM kolhoz_tree WHERE id=8'));
    }

    private function audit(): array
    {
        self::assertSame('kolhoz_test', getenv('DB_NAME'));
        $lines = [];
        exec(escapeshellarg(PHP_BINARY).' '.escapeshellarg(__DIR__.'/../../docker/check-catalog.php'), $lines, $status);
        return [$status, implode("\n", $lines)];
    }
}
