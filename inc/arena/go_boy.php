<?php
require_once 'inc/lib/action_token.php';
if (!isset($ku['id'])) { http_response_code(403); exit; }
if (isset($_GET['udar'])) {
    csrf_check();
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' && (int)$ku['arena2'] > 0) {
        http_response_code(405);
        exit;
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST'
        && (!isset($_POST['a_kuda'], $_POST['p_kuda'])
            || !is_string($_POST['a_kuda']) || !is_string($_POST['p_kuda'])
            || !in_array($_POST['a_kuda'], ['golova', 'body', 'nogi'], true)
            || !in_array($_POST['p_kuda'], ['golova', 'body', 'nogi'], true))) {
        http_response_code(400);
        exit;
    }
}
header("Refresh: 30; url=?add_boy&".random_int(1000,9999));
$user = $ku;
if(isset($_GET['LinkNoUser'])) echo "<div class='feedback'><ul><li class='title'><span>Извините, но самим собой играть нельзя!</span></li><li></li></ul></div>";

echo "<div class='content'>";

echo '<div class="block">';

        $udata2 = $ku;
		$req1 = db_query("SELECT * FROM `arena` WHERE `lider` = '".$udata2['nick']."' or `oponent` = '".$udata2['nick']."' LIMIT 1");
		$t = db_fetch_array($req1);
		$time = time();
        if (isset($_GET['udar']) && (!$t || !isset($t['timer']) || $time > (int)$t['timer'])) {
            http_response_code(409);
            exit;
        }
		if(!$t || $time > $t['timer'])
		{
		db_exec('DELETE FROM `tmp_arena` WHERE `usr` = ?', [(string)$udata2['nick']]);
		db_query("DELETE FROM `tmp_arena` WHERE `oponent` = '".$udata2['nick']."'");
		db_exec('DELETE FROM `arena` WHERE `oponent` = ?', [(string)$udata2['nick']]);
		header('Location: ?arena&LinkGoUserEnd'); exit;
		}

		$req2 = db_query("SELECT * FROM `tmp_arena` WHERE `oponent` = '".$udata2['nick']."' LIMIT 1");
		$ar2 = db_fetch_array($req2);
		$req = db_query("SELECT * FROM `tmp_arena` WHERE `usr` = '".$udata2['nick']."' LIMIT 1");
		$ar = db_fetch_array($req);
		$chek = db_num_rows($req);
        if (isset($_GET['udar'])) {
            $opponent = $t['lider'] === $ku['nick'] ? $t['oponent'] : $t['lider'];
            if (!$ar || !$ar2 || $opponent === 'not' || $ar['oponent'] !== $opponent
                || $ar2['usr'] !== $opponent || $ar2['oponent'] !== $ku['nick']) {
                http_response_code(409);
                exit;
            }
        }
		if($chek <= 0)
		{
		header('Location: ?arena'); exit;
		}
		$turnScope = static function (int $battleId, string $nick, string $opponent): string {
            $last = db_val('SELECT MAX(id) FROM msg_arena WHERE (usr=? AND oponent=?) OR (usr=? AND oponent=?)',
                [$nick, $opponent, $opponent, $nick]);
            return 'arena_turn:'.$battleId.':'.(int)$last;
        };
        $claimTurn = static function () use ($t, $ar, $ku, $turnScope): bool {
            $battle = db_row('SELECT lider, oponent, timer FROM arena WHERE id=? FOR UPDATE', [(int)$t['id']]);
            $nick = (string)$ku['nick'];
            $opponent = (string)$ar['oponent'];
            if (!$battle || (int)$battle['timer'] < time()
                || !(($battle['lider'] === $nick && $battle['oponent'] === $opponent)
                    || ($battle['lider'] === $opponent && $battle['oponent'] === $nick))) return false;
            $scope = $turnScope((int)$t['id'], $nick, $opponent);
            if (!action_token_consume_tx((int)$ku['id'], $scope, $_POST['once'] ?? null)) return false;
            return db_val('SELECT step FROM tmp_arena WHERE usr=? AND oponent=? FOR UPDATE', [$nick, $opponent]) === 'not';
        };
        if (isset($_GET['udar']) && $_SERVER['REQUEST_METHOD'] === 'POST' && $ar['step'] === 'yes') {
            http_response_code(409); return;
        }
        if($ar['step'] == 'yes')
		{
				echo'Вы сделали ход<br />ожидайте хода противника<br /><a href="?go_boy&amp;'.random_int(1000,9999).'">Обновить</a><br />';
echo '</div></div>';
 include_once 'inc/foot.php';
		}

////////////////////////////////////////////////////////////////////// pac 1


 if(isset($_GET['udar'])){
        $req = db_query("SELECT * FROM `arena` WHERE `lider` = '".$udata2['nick']."' LIMIT 1");
		$chek = db_fetch_array($req);
		if($chek && $chek['oponent'] == 'not')
		{
		echo'Нет противника<br />';
		echo'<a href="?go_boy&amp;'.random_int(1000,9999).'">Обновить</a> | <a href="?go_boy&exit&go=lider'.csrf_q().'">Отменить</a><br />';
		echo '</div></div>'; include 'inc/foot.php'; exit;
		}
		$req = db_query("SELECT * FROM `tmp_arena` WHERE `usr` = '".$udata2['nick']."'");
		$chek = db_num_rows($req);
		if($chek <= 0)
		{
		header('Location: ?arena'); exit;
		}
			$req = db_query("SELECT * FROM `kolhoz_user` WHERE `nick` = '".$ar['oponent']."' LIMIT 1");
			$op = db_fetch_array($req);
            if (!$op) {
                http_response_code(409);
                exit;
            }
            // Пустое здоровье разрешалось завершить переходом по ссылке; только с токеном.
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                echo 'Вас забросали овощами. Вы проиграли.';
                echo '<br /><a href="?arena">Продолжить</a><br />';
                db_exec('DELETE FROM `tmp_arena` WHERE `usr` = ?', [(string)$udata2['nick']]);
                db_exec('DELETE FROM `tmp_arena` WHERE `usr` = ?', [(string)$op['nick']]);
                db_exec('DELETE FROM `arena` WHERE `oponent` = ?', [(string)$udata2['nick']]);
                echo '</div></div>'; include 'inc/foot.php'; exit;
            }
				$attack = db_escape($_POST['a_kuda']);
				$protect = db_escape($_POST['p_kuda']);
					if($_POST['a_kuda'] == 'golova')
					{
$ref=random_int(0,20);
					$uron = $ku['arena1']+$ref;
$msg = 'Удар в голову на '.$uron.' урона';
					}
					if($_POST['a_kuda'] == 'body')
					{

					$ref = random_int(0,10);
					$uron = $ku['arena1']+$ref;
$msg = 'Удар в торс на '.$uron.' урона';
					}
					if($_POST['a_kuda'] == 'nogi')
					{
					$ref = random_int(0,5);
					$uron = $ku['arena1']+$ref;
$msg = 'Удар в ноги на '.$uron.' урона';
					}

					if($uron > $op['arena2'])
					{
                        require_once 'inc/lib/experience.php';
                        $arenaBase='0';
                        foreach (['arena1','arena2','arena3','arena4','arena5'] as $arenaField) $arenaBase=experience_add($arenaBase,(string)$ku[$arenaField]);
                        $exp=experience_universal(experience_product($arenaBase,(string)$ku['arena_win']), get_defined_vars(), isset($dexp));
                        $ret = $ku['arena5']*$ku['arena4'];
                        $uid = (int)$ku['id'];
                        $opponentId = (int)$op['id'];
                        $battleId = (int)$t['id'];
                        $winnerNick = $udata2['nick'];
                        $opponentNick = $op['nick'];
                        $won = db_tx(function () use ($uid, $opponentId, $battleId, $winnerNick, $opponentNick, $ref, $exp, $ret, $claimTurn) {
                            if (!$claimTurn()) return false;
                            // Только первый завершивший запрос получает награду за этот бой.
                            if (db_exec('DELETE FROM `arena` WHERE `id` = ? AND ((`lider` = ? AND `oponent` = ?) OR (`lider` = ? AND `oponent` = ?))', [$battleId, $winnerNick, $opponentNick, $opponentNick, $winnerNick]) !== 1) return false;
                            if (db_exec('UPDATE `kolhoz_user` SET `arena_win` = CAST(`arena_win` AS SIGNED) + 1, `arena2` = ? WHERE `id` = ?', [$ref, $uid]) !== 1) return false;
                            if (db_exec('DELETE FROM `tmp_arena` WHERE `usr` = ? OR `usr` = ?', [$winnerNick, $opponentNick]) < 0 || mysqli_warning_count($GLOBALS['db']) !== 0) throw new \RuntimeException('Не удалось завершить бой');
                            if (db_exec('UPDATE `kolhoz_user` SET `arena2` = 0 WHERE `id` = ?', [$opponentId]) < 0 || mysqli_warning_count($GLOBALS['db']) !== 0) throw new \RuntimeException('Не удалось обновить соперника');
                            wallet_adjust($uid, 'rating', $exp);
                            wallet_adjust($uid, 'money', $ret);
                            update_mc(experience_multiply($exp,100));
                            return true;
                        });
                        if (!$won) {
                            if (http_response_code() === 409) return;
                            header('Location: ?arena&LinkGoUserEnd');
                            exit;
                        }
                        echo 'Вы победили игрока '.$op['nick'];
                        echo '<br /><a href="?arena">Продолжить</a><br />';
                        $_SESSION['rating']=$exp;
                        $_SESSION['monboy']=$ret;
echo'</div>';
include_once 'inc/foot.php';
exit;
					}
					if($ku['arena2'] <= 0)
					{
echo 'Вас забросали овощами. Вы проиграли.';
						echo '<br /><a href="?arena">Продолжить</a><br />';
						db_exec('DELETE FROM `tmp_arena` WHERE `usr` = ?', [(string)$udata2['nick']]);
						db_exec('DELETE FROM `tmp_arena` WHERE `usr` = ?', [(string)$op['nick']]);
						db_exec('DELETE FROM `arena` WHERE `oponent` = ?', [(string)$udata2['nick']]);
						echo '</div></div>'; include 'inc/foot.php'; exit;
					}
					$uron = $op['arena2'] - $uron;
					if($uron <= 0)
					{
					$uron = $op['arena2'] - 0;
$msg = '0 урона';
					}
					if($attack == $ar2['protect'])
					{
					$uron = $op['arena2'] -0;
					$msg = 'Вы заблокировали удар';
					}
					$time = time()+30;
				$moved = db_tx(static function () use ($claimTurn, $udata2, $ar, $msg, $time, $protect, $attack, $uron): bool {
                    if (!$claimTurn()) return false;
                    $nick = (string)$udata2['nick'];
                    $opponent = (string)$ar['oponent'];
                    if (db_exec("UPDATE tmp_arena SET step='yes', protect=?, attack=? WHERE usr=? AND oponent=? AND step='not'", [$protect,$attack,$nick,$opponent]) !== 1) return false;
                    if (db_val('SELECT usr FROM tmp_arena WHERE usr=? AND oponent=? FOR UPDATE', [$opponent,$nick]) === null) return false;
                    db_exec("UPDATE tmp_arena SET step='not' WHERE usr=? AND oponent=?", [$opponent,$nick]);
                    db_exec('UPDATE kolhoz_user SET arena2=? WHERE nick=?', [$uron,$opponent]);
                    return db_exec('INSERT INTO msg_arena (usr,oponent,msg,time) VALUES (?,?,?,?)', [$nick,$opponent,$msg,$time]) === 1;
                });
                if (!$moved) { http_response_code(409); return; }
                header('Location: ?go_boy');
 }elseif(isset($_GET['exit'])){
csrf_check();
 if($_GET['go'] == 'lider')
		{
			db_query("DELETE FROM `tmp_arena` WHERE `usr` = '".$ku['nick']."'");
			db_query("DELETE FROM `tmp_arena` WHERE `oponent` = '".$ku['nick']."'");
			db_query("DELETE FROM `arena` WHERE `lider` = '".$ku['nick']."'");
			header("Location: ?arena"); exit;
		}


 }else{



                                        if($ku['arena2'] <= 0)
					{
						header('Location: ?go_boy&udar'.csrf_q());

						exit;
					}
		$req = db_query("SELECT * FROM `arena` WHERE `lider` = '".$udata2['nick']."' LIMIT 1");
		$chek = db_fetch_array($req);
		if($chek && $chek['oponent'] == 'not')
		{
		echo'Заявка создана. Ожидайте соперника<br />';
		echo'<img width="16" height="16" src="images/icons/refresh.png" alt="o"> <a href="?go_boy&amp;'.random_int(1000,9999).'">Обновить</a><br /><img alt="" width="16" height="16" src="images/icons/cross.png"> <a href="?go_boy&exit&go=lider'.csrf_q().'">Отменить</a><br />';
		echo '</div></div>'; include 'inc/foot.php'; exit;
		}
		$req = db_query("SELECT * FROM `kolhoz_user` WHERE `nick` = '".$ar['oponent']."' LIMIT 1");
		$op = db_fetch_array($req);
		echo'Жизни противника '.$ar['oponent'].' <img width="16" height="16" src="images/icons/heart.png" alt="o"/> '.$op['arena2'].'<br />';
        echo'Ваши жизни <img width="16" height="16" src="images/icons/heart.png" alt="o"/> '.$ku['arena2'];

echo '<li>Ваши способности: <span>
<span>
<img width="16" height="16" src="images/icons/sword.png" alt="Мощн" title="Мощн"/>&nbsp;<span class="title">'.$ku['arena1'].'</span>&nbsp;
</span><span>
<img width="16" height="16" src="images/icons/heart.png" alt="Жив" title="Жив"/>&nbsp;<span class="title">'.$ku['arena2'].' </span>&nbsp;
</span><span>
<img width="16" height="16" src="images/icons/shield.png" alt="Защита" title="Защита"/>&nbsp;<span class="title">'.$ku['arena3'].'</span>&nbsp;
</span>
</span></li>';

$once = action_token_issue((int)$ku['id'], $turnScope((int)$t['id'], (string)$ku['nick'], (string)$ar['oponent']));
echo '<form action="?go_boy&udar" method="post">'.csrf_field().'<input type="hidden" name="once" value="'.$once.'">';
				echo "Бросить:<br/>
				<select name=\"a_kuda\">
<option value=\"golova\">Вверх</option>
<option value=\"body\">По центру</option>
<option value=\"nogi\">Вниз</option>
				</select><br/>";
echo "Защищаем:<br/>
				<select name=\"p_kuda\">
<option value=\"golova\">Верх</option>
<option value=\"body\">Центр</option>
<option value=\"nogi\">Низ</option>
				</select><br/>";
echo '<input class="button" type="submit" value="Кидаем" /></form>';

			$req = db_query("SELECT * FROM `msg_arena` WHERE `oponent` = '".$udata2['nick']."' ORDER BY `id` DESC LIMIT 10");
$avto = db_num_rows($req);

while($msg = db_fetch_array($req)){
					if(time() < $msg['time'])
					{
echo $msg['msg'];

			echo '<br />';
					}
			}

 }


$_SESSION['msg']=$msg;


echo '</div></div>';
include_once 'inc/foot.php';



?>



				