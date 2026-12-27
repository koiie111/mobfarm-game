<?php
declare(strict_types=1);

final class PublicRootTest extends HttpTestCase
{
    public function testOnlyPublicEntryPointsAndAssetsAreServed(): void
    {
        foreach (['index.php', 'main.css', 'favicon.ico', 'images/noimage.svg', 'inc/Pet/1.png', 'zags/img.png'] as $path) {
            self::assertSame(200, $this->get($path, false)['code'], $path);
        }
        foreach (['guest.php','toponline.php'] as $path) {
            $response = $this->get($path, false);
            self::assertSame(200, $response['code'], $path);
            self::assertMatchesRegularExpression('/^\d+$/D', trim($response['body']), $path);
        }
        foreach (['inc/bootstrap.php','inc/db.php','zags/index.php','_cron/g1.php','session.txt','public/index.php','oshubka.html'] as $path) {
            self::assertContains($this->get($path, false)['code'], [403,404], $path);
        }
    }
}
