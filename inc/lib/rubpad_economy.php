<?php
declare(strict_types=1);
/**
 * @return array{gift: array<string, mixed>, won: int|null}|false
 */
function rubpad_state(int $uid, int $now, bool $take, ?callable $authorize = null): array|false
{
    return db_tx(function () use ($uid, $now, $take, $authorize) {
        if (db_val('SELECT `id` FROM `kolhoz_user` WHERE `id` = ? FOR UPDATE', [$uid]) === null) throw new \RuntimeException('Не найден игрок');
        if ($take && $authorize !== null && !$authorize()) return false;
        $result=db_run('SELECT `last_auth`, `stage` FROM `kolhoz_podarok` WHERE `user_id` = ? FOR UPDATE', [$uid]);
        if (!($result instanceof mysqli_result)) throw new \RuntimeException('Не удалось прочитать рубинопад');
        $gift=db_fetch_assoc($result);
        if (!$gift) {
            if (db_exec('INSERT INTO `kolhoz_podarok` (`user_id`, `last_auth`, `stage`) VALUES (?, 0, 1)', [$uid]) !== 1 || mysqli_warning_count($GLOBALS['db']) !== 0) throw new \RuntimeException('Не удалось создать рубинопад');
            $gift=['last_auth'=>'0','stage'=>'1'];
        }
        $won=null; $stage=(int)$gift['stage'];
        $prizes=[1=>10,2=>20,3=>30,4=>40,5=>50,6=>60,7=>10000];
        if ($take && (int)$gift['last_auth']+84600 < $now && isset($prizes[$stage])) {
            wallet_add($uid, 'rubies', $prizes[$stage]);
            $next=$stage===7 ? 1 : $stage+1;
            if (db_exec('UPDATE `kolhoz_podarok` SET `last_auth` = ?, `stage` = ? WHERE `user_id` = ?', [$now,$next,$uid]) !== 1 || mysqli_warning_count($GLOBALS['db']) !== 0) throw new \RuntimeException('Не удалось сохранить рубинопад');
            $gift=['last_auth'=>(string)$now,'stage'=>(string)$next]; $won=$stage;
        }
        return ['gift'=>$gift,'won'=>$won];
    });
}
