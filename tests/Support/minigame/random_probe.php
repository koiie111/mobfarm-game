<?php
declare(strict_types=1);
namespace GameRandomProbe;
function csrf_check(): void {}
function csrf_q(): string { return ''; }
function rand(int $min, int $max): never { throw new \RuntimeException('Legacy generator called'); }
function random_int(int $min, int $max): int
{
    $GLOBALS['bounds'][] = [$min, $max];
    $value = array_shift($GLOBALS['draws']);
    if (!is_int($value) || $value < $min || $value > $max) {
        throw new \RuntimeException('Invalid test draw');
    }
    return $value;
}
function db_tx(callable $operation): mixed { return $operation(); }
function db_row(string $sql, array $args = []): array { return ['rubies' => '20', 'cherv' => 5, 'puly' => 5, 'pulym' => 5]; }
function db_val(string $sql, array $args = []): int { return 5; }
function action_token_consume_tx(int $uid, string $scope, mixed $token): bool { return true; }
function action_token_issue(int $uid, string $scope): string { return 'token'; }
function minigame_has_ruby(string $amount): bool { return true; }
function minigame_apply(int $uid, string $field, int $rubies, int $ammo): void { $GLOBALS['effect'] = [$uid, $field, $rubies, $ammo]; }
function wallet_sync_snapshot(int $uid, string $currency): void {}
[$script, $game, $mode] = $argv;
$files = ['rib' => 'rib.php', 'vegetable' => 'ruletka.php', 'maze' => 'ruletkam.php'];
$first = $mode === 'win' ? ($game === 'vegetable' ? 5 : 1) : ($mode === 'find' ? 3 : 2);
$GLOBALS['draws'] = [$first, $mode === 'find' ? 1 : 5];
$GLOBALS['bounds'] = [];
$GLOBALS['effect'] = null;
$ku = ['id' => 3];
$_GET = ['go' => 1, 'once' => 'test'];
$source = file_get_contents(__DIR__ . '/../../../inc/' . $files[$game]);
$source = str_replace(["require_once 'inc/lib/minigame_economy.php';", "require_once 'inc/lib/action_token.php';", "include_once 'inc/foot.php';"], '', $source);
ob_start();
eval('namespace GameRandomProbe; ?>' . $source);
ob_end_clean();
echo json_encode([$GLOBALS['bounds'], $GLOBALS['effect']], JSON_THROW_ON_ERROR);
