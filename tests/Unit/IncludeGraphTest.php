<?php

use PHPUnit\Framework\TestCase;

final class IncludeGraphTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir() . '/include-graph-' . bin2hex(random_bytes(8));
        mkdir($this->root . '/inc', 0777, true);
        mkdir($this->root . '/_cron', 0777, true);
        file_put_contents($this->root.'/index.php', <<<'PHP'
<?php
// include 'inc/commented.php';
include 'inc/literal.php';
require_once __DIR__.'/inc/by_dir.php';
include dirname(__FILE__).'/inc/by_file.php';
include dirname(__DIR__).'/outside-marker.php';
include '/synthetic-secret/path.php';
include $doc_root.'/inc/by_root.php';
include 'inc/absent.php';
include $dynamic;
include 'inc/config.local.php';
PHP);
        foreach (['literal','by_dir','by_file','by_root','commented','route'] as $name) file_put_contents($this->root.'/inc/'.$name.'.php', '<?php');
        file_put_contents($this->root.'/inc/config.local.php', '<?php SECRET_SYNTHETIC_MARKER');
        file_put_contents($this->root.'/inc/config.prod.php', '<?php SECRET_SYNTHETIC_MARKER');
        file_put_contents($this->root.'/_cron/cron_key.php', '<?php SECRET_SYNTHETIC_MARKER');
        $this->git(['init','-q']); $this->git(['add','-A']);
        $this->git(['-c','user.name=Test','-c','user.email=test@example.test','commit','-qm','fixture']);
    }
    private function git(array $args): void
    {
        $p=proc_open(array_merge(['git','-C',$this->root], $args), [1=>['pipe','w'],2=>['pipe','w']], $pipes);
        self::assertIsResource($p); stream_get_contents($pipes[1]); $error=stream_get_contents($pipes[2]); fclose($pipes[1]); fclose($pipes[2]);
        self::assertSame(0, proc_close($p), $error);
    }
    private function runGraph(array $args = []): string
    {
        $p=proc_open(array_merge([PHP_BINARY, __DIR__.'/../../docker/include-graph.php', '--root='.$this->root], $args), [1=>['pipe','w'],2=>['pipe','w']], $pipes);
        self::assertIsResource($p); $out=stream_get_contents($pipes[1]); $err=stream_get_contents($pipes[2]); fclose($pipes[1]); fclose($pipes[2]);
        self::assertSame(0, proc_close($p), $err); return $out;
    }
    public function testLiteralPathsCommentsDynamicAndPrivateFiles(): void
    {
        $report=$this->runGraph();
        foreach (['literal','by_dir','by_file','by_root'] as $name) self::assertStringNotContainsString('| `inc/'.$name.'.php`', $report);
        self::assertStringContainsString('| `inc/commented.php`', $report);
        self::assertStringContainsString('| `inc/route.php`', $report);
        self::assertStringContainsString('inc/absent.php', $report);
        self::assertStringContainsString('[внешний абсолютный путь]', $report);
        self::assertStringNotContainsString('/synthetic-secret/', $report);
        self::assertStringContainsString('динамических include: 1', $report);
        self::assertStringNotContainsString('SECRET_SYNTHETIC_MARKER', $report);
        self::assertStringNotContainsString('| `inc/config.local.php`', $report);
        self::assertStringNotContainsString('| `inc/config.prod.php`', $report);
    }
    public function testReachedJsonListsOnlyReachedNonPrivateFiles(): void
    {
        $paths=json_decode($this->runGraph(['--reached-json']), true, 512, JSON_THROW_ON_ERROR);
        self::assertContains('index.php',$paths);
        self::assertContains('inc/literal.php',$paths);
        self::assertNotContains('inc/commented.php',$paths);
        self::assertNotContains('inc/config.local.php',$paths);
        self::assertNotContains('_cron/cron_key.php',$paths);
    }
    public function testExplicitFutureRouteBecomesRoot(): void
    {
        $routeFile=$this->root.'/include-graph-routes.json'; file_put_contents($routeFile, '["inc/route.php","inc/unknown.php"]');
        $report=$this->runGraph(['--routes='.$routeFile]);
        self::assertStringNotContainsString('| `inc/route.php`', $report);
        self::assertStringContainsString('`inc/unknown.php`', $report);
    }
    public function testActiveRouteTablesAndAdminWhitelistAreReadWithoutExecutingPhp(): void
    {
        file_put_contents($this->root.'/index.php', "<?php require 'inc/routes.php'; include 'inc/dispatch.php';");
        file_put_contents($this->root.'/inc/routes.php', <<<'PHP'
<?php
file_put_contents(__DIR__.'/EXECUTED', 'unsafe');
const ROUTES_ACTIVE = [['page', 'inc/route.php', null]];
const ROUTES_ADMIN = ['fish' => 'inc/admin.fish.php'];
const ROUTES_UNUSED = [['page', 'inc/unused.php', null]];
PHP);
        file_put_contents($this->root.'/inc/dispatch.php', '<?php include route_first(ROUTES_ACTIVE, $_GET, 1); include ROUTES_ADMIN[$_GET["admin"]];');
        foreach (['admin.fish','unused'] as $name) file_put_contents($this->root.'/inc/'.$name.'.php', '<?php');
        $this->git(['add','-A']);
        $paths=json_decode($this->runGraph(['--reached-json']), true, 512, JSON_THROW_ON_ERROR);
        self::assertContains('inc/route.php', $paths);
        self::assertContains('inc/admin.fish.php', $paths);
        self::assertNotContains('inc/unused.php', $paths);
        self::assertFileDoesNotExist($this->root.'/inc/EXECUTED');
    }
    protected function tearDown(): void
    {
        $items = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($this->root, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
        foreach ($items as $item) $item->isDir() && !$item->isLink() ? rmdir($item->getPathname()) : unlink($item->getPathname());
        rmdir($this->root);
    }
}
