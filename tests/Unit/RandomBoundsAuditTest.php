<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class RandomBoundsAuditTest extends TestCase
{
    public function testGameUsesSecureRandomnessAndOrderedBounds(): void
    {
        $root = dirname(__DIR__, 2);
        $files = [$root.'/public/index.php', $root.'/public/guest.php', $root.'/public/toponline.php'];
        foreach (['inc', '_cron', 'zags'] as $directory) {
            foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root.'/'.$directory)) as $file) {
                if ($file->isFile() && $file->getExtension() === 'php'
                    && !in_array($file->getFilename(), ['config.local.php', 'cron_key.php'], true)) {
                    $files[] = $file->getPathname();
                }
            }
        }
        $checked = 0;
        foreach ($files as $file) {
            $source = file_get_contents($file);
            // SQL RAND(), строки и комментарии не являются вызовами PHP.
            foreach (PhpToken::tokenize($source) as $token) {
                if ($token->is([T_STRING, T_NAME_FULLY_QUALIFIED])
                    && in_array(strtolower(ltrim($token->text, '\\')), ['rand','mt_rand','srand','mt_srand','array_rand'], true)) {
                    self::fail($file.':'.$token->line.' — '.$token->text);
                }
            }
            preg_match_all('/\brandom_int\s*\(\s*(-?\d+)\s*,\s*(-?\d+)\s*\)/', $source, $ranges, PREG_SET_ORDER);
            foreach ($ranges as $range) {
                self::assertLessThanOrEqual((int)$range[2], (int)$range[1], $file);
                $checked++;
            }
        }
        self::assertGreaterThan(0, $checked);
    }
}
