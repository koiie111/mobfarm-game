<?php

final class ProduceShopContextTest extends \PHPUnit\Framework\TestCase
{
    public function testMissingActorStopsBeforeQueriesOrTokenIssuance(): void
    {
        $before = $_GET;
        try {
            $_GET = ['select' => '5'];
            foreach (['buy_plant.php', 'buy_plant2.php'] as $file) {
                foreach ([null, [], ['id' => 0, 'level' => 1]] as $ku) {
                    http_response_code(200);
                    ob_start();
                    include __DIR__ . '/../../inc/' . $file;
                    $body = ob_get_clean();
                    self::assertSame(403, http_response_code(), $file);
                    self::assertSame('', $body, $file);
                }
            }
        } finally {
            $_GET = $before;
            http_response_code(200);
        }
    }
}
