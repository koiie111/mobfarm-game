<?php
use PHPUnit\Framework\TestCase;

final class QueryCliTest extends TestCase
{
    private function measure(string $nick): array
    {
        $command = escapeshellarg(PHP_BINARY) . ' -d display_errors=stderr -d error_reporting=-1 ' . escapeshellarg(__DIR__ . '/../../docker/queries.php') . ' forum ' . escapeshellarg($nick) . ' 2>&1';
        exec($command, $lines, $status);
        return [$status, implode("\n", $lines)];
    }

    public function testInvalidLoginCannotProduceGuestMeasurement(): void
    {
        [$status, $output] = $this->measure('not_a_fixture_user');
        $this->assertNotSame(0, $status);
        $this->assertStringNotContainsString('SQL-запросов:', $output);
    }

    public function testValidLoginMeasuresRequestedPage(): void
    {
        [$status, $output] = $this->measure('t_mid');
        $this->assertSame(0, $status, $output);
        $this->assertStringNotContainsString('curl_close()', $output);
        $this->assertMatchesRegularExpression('/t_mid \?forum: HTTP 200, SQL-запросов: [1-9][0-9]*/u', $output);
    }
}
