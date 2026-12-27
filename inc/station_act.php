<?php
if (($mc['station'] ?? 0) == 1) {
    $ctid = (int)$mc['id'];
    $cena2 = 0;
    $q = db_querll('SELECT `id` FROM `kolhoz_collective_heli` WHERE `id_collective` = ? AND `heli` != 0 ORDER BY `time` DESC', [$ctid]);
    while ($post = db_fetch_array($q)) {
        $heliId = (int)$post['id'];
        $spent = db_tx(function () use ($ctid, $heliId) {
            $collective = db_row('SELECT `station`, `money` FROM `kolhoz_collective` WHERE `id` = ? FOR UPDATE', [$ctid]);
            $heli = db_row('SELECT `heli`, `gaz` FROM `kolhoz_collective_heli` WHERE `id` = ? AND `id_collective` = ? FOR UPDATE', [$heliId, $ctid]);
            if (!$collective || $collective['station'] != 1 || !$heli || !$heli['heli']) return 0;
            $max = $heli['heli'] == 3 ? 500 : ($heli['heli'] == 4 ? 2500 : 250);
            $fuel = (int)$heli['gaz'];
            if ($fuel > $max / 10) return 0;
            $money = (string)$collective['money'];
            if (!preg_match('/^\d+(?:\.\d{1,6})?$/D', $money) || strlen(ltrim(explode('.', $money)[0], '0')) > 59) {
                throw new \RuntimeException('Недопустимая точность баланса колхоза');
            }
            $litres = (int)db_val('SELECT LEAST(FLOOR(CAST(? AS DECIMAL(65,6)) / 1000), ?)', [$money, $max - $fuel]);
            if ($litres <= 0) return 0;
            $price = $litres * 1000;
            $changed = db_exec("UPDATE `kolhoz_collective` SET `money` = TRIM(TRAILING '.' FROM TRIM(TRAILING '0' FROM CAST(CAST(`money` AS DECIMAL(65,6)) - ? AS CHAR))) WHERE `id` = ?", [$price, $ctid]);
            if ($changed !== 1 || mysqli_warning_count($GLOBALS['db']) !== 0) throw new \RuntimeException('Не удалось списать стоимость топлива');
            $changed = db_exec('UPDATE `kolhoz_collective_heli` SET `gaz` = `gaz` + ? WHERE `id` = ? AND `id_collective` = ?', [$litres, $heliId, $ctid]);
            if ($changed !== 1 || mysqli_warning_count($GLOBALS['db']) !== 0) throw new \RuntimeException('Не удалось заправить вертолёт');
            return $price;
        });
        $cena2 += $spent;
    }
    ct_wallet_sync_snapshot($ctid, 'money');
}
?>
