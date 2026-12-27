<?php

use PHPUnit\Framework\TestCase;

final class FishCatalogIncludeTest extends TestCase
{
    /** @return list<string> */
    private function includes(string $source): array
    {
        $tokens = token_get_all($source); $includes = [];
        foreach ($tokens as $i => $token) {
            if (!is_array($token) || !in_array($token[0], [T_INCLUDE, T_INCLUDE_ONCE, T_REQUIRE, T_REQUIRE_ONCE], true)) continue;
            $expression = '';
            for ($j=$i+1; $j<count($tokens); $j++) {
                $part=$tokens[$j]; $text=is_array($part) ? $part[1] : $part;
                if ($text === ';') break;
                if (!is_array($part) || !in_array($part[0], [T_WHITESPACE,T_COMMENT,T_DOC_COMMENT], true)) $expression.=$text;
            }
            $includes[]=$expression;
        }
        return $includes;
    }

    public function testCatalogOnlyIncludesKnownLocalFiles(): void
    {
        $source = file_get_contents(__DIR__ . '/../../inc/fishs.php');
        self::assertNotFalse($source);
        // Второй допустимый include добавляется вместе с BUG-17, если пакет уже интегрирован.
        $valid = ["'inc/foot.php'", "__DIR__.'/lib/catalog_image.php'"];
        $includes = $this->includes($source);
        foreach ($includes as $expression) self::assertContains($expression, $valid);
        self::assertContains("'inc/foot.php'", $includes);
    }

    public function testSyntheticInjectedIncludeIsDetectedWithoutExecutingIt(): void
    {
        $source = <<<'PHP'
<?php
if (isset($_GET['probe'])) { include_once '/synthetic-only/probe.php'; }
include_once 'inc/foot.php';
PHP;
        self::assertSame(["'/synthetic-only/probe.php'", "'inc/foot.php'"], $this->includes($source));
    }
}
