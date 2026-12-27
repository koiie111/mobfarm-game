<?php
declare(strict_types=1);

use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../inc/lib/action_token.php';

final class ActionTokenTest extends TestCase
{
    #[RunInSeparateProcess]
    public function testBindingExpiryReplayAndNewAction(): void
    {
        session_start();
        $token = action_token_issue(7, 'transfer');
        self::assertFalse(action_token_consume(7, 'transfer', ['invalid']));
        self::assertFalse(action_token_consume(8, 'transfer', $token));
        self::assertSame(409, http_response_code());
        self::assertFalse(action_token_consume(7, 'gift', $token));
        $actions = 0;
        if (action_token_consume(7, 'transfer', $token)) $actions++;
        if (action_token_consume(7, 'transfer', $token)) $actions++;
        self::assertSame(1, $actions);
        self::assertSame(409, http_response_code());
        $expired = action_token_issue(7, 'transfer');
        $_SESSION['action_tokens'][$expired]['expires'] = time() - 1;
        self::assertFalse(action_token_consume(7, 'transfer', $expired));
        $next = action_token_issue(7, 'transfer');
        self::assertNotSame($token, $next);
        if (action_token_consume(7, 'transfer', $next)) $actions++;
        self::assertSame(2, $actions);
        session_write_close();
    }

    #[RunInSeparateProcess]
    public function testBoundedStorageAndClosedSession(): void
    {
        session_start();
        $first = action_token_issue(7, 'gift');
        for ($i = 0; $i < ACTION_TOKEN_LIMIT; $i++) $last = action_token_issue(7, 'gift');
        self::assertCount(ACTION_TOKEN_LIMIT, $_SESSION['action_tokens']);
        self::assertFalse(action_token_consume(7, 'gift', $first));
        self::assertTrue(action_token_consume(7, 'gift', $last));
        $_SESSION['action_tokens'] = 'invalid';
        self::assertFalse(action_token_consume(7, 'gift', $last));
        session_write_close();
        $this->expectException(LogicException::class);
        action_token_consume(7, 'gift', $last);
    }

    #[RunInSeparateProcess]
    public function testConcurrentRequestsExecuteOnce(): void
    {
        $path = sys_get_temp_dir() . '/action-token-' . bin2hex(random_bytes(8));
        mkdir($path, 0700);
        session_save_path($path);
        session_id(bin2hex(random_bytes(16)));
        session_start();
        $id = session_id();
        $token = action_token_issue(7, 'transfer');
        session_write_close();
        $command = [PHP_BINARY, __DIR__ . '/../Support/action_token/worker.php', $path, $id, $token];
        $spec = [1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
        $a = proc_open($command, $spec, $pipesA);
        $b = proc_open($command, $spec, $pipesB);
        self::assertIsResource($a);
        self::assertIsResource($b);
        $outputs = [];
        foreach ([[$a, $pipesA], [$b, $pipesB]] as [$process, $pipes]) {
            $outputs[] = stream_get_contents($pipes[1]);
            $error = stream_get_contents($pipes[2]);
            fclose($pipes[1]); fclose($pipes[2]);
            self::assertSame(0, proc_close($process), $error);
        }
        sort($outputs);
        self::assertSame(['409', 'ok'], $outputs);
        session_id($id);
        session_start();
        self::assertSame(1, $_SESSION['actions']);
        session_destroy();
        rmdir($path);
    }
}
