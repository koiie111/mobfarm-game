<?php
namespace LotterySchemaHarness;
require_once __DIR__ . '/../../inc/lib/experience.php';
function random_int(int $min, int $max): int { return $GLOBALS['schema_draw_random'][$GLOBALS['schema_draw_index']++] ?? $min; }
function csrf_check(): void {}
function action_token_consume_tx($uid,$scope,$token): bool { return true; }
function action_token_issue($uid,$scope): string { return str_repeat('0',64); }
function csrf_q(): string { return ''; }
function rating($value): string { return (string)$value; }
function minus_money($amount) { return \wallet_adjust((int)$GLOBALS['ku']['id'], 'money', $amount, -1); }
function plus_rating($amount) { return \wallet_adjust((int)$GLOBALS['ku']['id'], 'rating', $amount); }
function draw(array $random): void {
    global $ku, $mc, $time;
    $GLOBALS['schema_draw_random'] = $random;
    $GLOBALS['schema_draw_index'] = 0;
    $_GET['start'] = '1';
    $_SESSION = [];
    $time = time();
    $source = file_get_contents(__DIR__ . '/../../inc/lottery.php');
    // Внутри eval завершаем только включение и даём тесту проверить остаток и отсутствие выигрыша.
    $source = str_replace('header("Location:?lottery"); exit;', 'return;', $source, $replaced);
    if ($replaced !== 1) throw new \LogicException('Изменился переход при недостатке монет');
    $source = str_replace(["include_once 'inc/foot.php';", "require_once __DIR__ . '/lib/action_token.php';", "require_once __DIR__ . '/lib/experience.php';"], '', $source);
    ob_start();
    try { eval('namespace LotterySchemaHarness; ?>' . $source); }
    finally { ob_end_clean(); }
}
