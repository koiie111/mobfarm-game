<?php
declare(strict_types=1);

require_once __DIR__.'/action_token.php';
require_once __DIR__.'/cellar_initialization.php';
require_once __DIR__.'/pond_initialization.php';

/** @param array<string,mixed> $cfg */
function bed_confirm(array $cfg, int $uid, string $action, string $scope, bool $purchase): void
{
    $route = $cfg['route'];
    $token = action_token_issue($uid, $scope);
    $outer = $purchase && !$cfg['cellar'];
    $pondClean = !$purchase && $cfg['pond'];
    echo '<div class="event"><h1>Подтверждение</h1></div><div class="content">';
    if ($outer || $pondClean) echo '<div class="content block">';
    if (!$pondClean) echo '<ul class="block">';
    echo '<li><span class="title">Вы уверены?</span></li>';
    echo $pondClean ? '<li>' : '<li class="pt">';
    echo '<img alt="" width="16" height="16" src="images/icons/tick.png"> <a href="?'.$route.'&'.$action.'&ok'.csrf_q().'&once='.$token.'"><span>';
    if (!$purchase || !$cfg['cellar']) echo "\n";
    echo 'Да, подтверждаю</span></a></li><li><img alt="" width="16" height="16" src="images/icons/cross.png"> <a href="?'.$route.'"><span>
Нет, отказываюсь</span></a></li>';
    if (!$pondClean) echo '</ul>';
    if ($outer) echo '</div>';
    include_once 'inc/foot.php';
}
