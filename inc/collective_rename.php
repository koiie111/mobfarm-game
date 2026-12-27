<?php 
if (!isset($mc) || !is_array($mc) || empty($mc['id'])) { http_response_code(404); return; }

require_once __DIR__.'/lib/collective_council.php';
if ((int)($mcu['status'] ?? 0) !== 1) { http_response_code(403); exit; }
$uid = (int)($ku['id'] ?? 0);
$cena=10000;
if (isset($_POST['name'])) {
    csrf_check();
    $name = $_POST['name'];
    if (!is_string($name) || strlen2($name) < 2 || strlen2($name) > 24) {
        err_game("Длина названия должна быть от 2 до 24 символов.");
    } else {
        $ctid = (int)$mc['id'];
        $reason = '';
        $renamed = db_tx(static function () use ($uid, $ctid, $cena, $name, &$reason): bool {
            if (!collective_council_authorize($uid, $ctid, 'rename', $_POST['once'] ?? null, true)) return false;
            if (db_val('SELECT name FROM kolhoz_collective WHERE id = ?', [$ctid]) === $name) {
                $reason = 'Выберите другое имя.';
                return false;
            }
            if (db_val('SELECT id FROM kolhoz_collective WHERE name = ? AND id != ? LIMIT 1', [$name, $ctid]) !== null) {
                $reason = 'Введённое название уже занято.';
                return false;
            }
            if (!ct_wallet_spend($ctid, 'rubies', $cena)) return false;
            return db_exec('UPDATE kolhoz_collective SET name = ? WHERE id = ?', [$name, $ctid]) === 1;
        });
        if (http_response_code() === 409) exit;
        if ($renamed) {
            header("Location:?mycollective");
            exit;
        }
        if ($reason !== '') err_game($reason);
        else {
            ct_wallet_sync_snapshot($ctid, 'rubies');
            no_rubies_ct(max(0, $cena-$mc['rubies']));
        }
    }
}
echo '<div class="event"><h1>Переименование колхоза '.hsc($mc['name']).'</h1></div>
<div class="content">
<div class="content block">';
?>
<form action="" method="post"><?php echo csrf_field(); ?>
<input type="hidden" name="once" value="<?php echo action_token_issue($uid, "council:$mc[id]:rename"); ?>">
<label>
Название:<br/>
<input type="text" class="wide" value="" name="name"><br/>
</label>
<input type="submit" value="Переименовать">
</form>
<div class="small">Цена: <img width="16" height="16" src="images/icons/ruby.png" alt="o"> <span class="title"><?php  echo $cena; ?></span></div>
</div>
<?php 
include_once 'inc/foot.php';
?>