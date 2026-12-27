<?php
function wallet_decimal_string(string $value): string { return $value; }
function update_mc($rating) {}
function db_tx($callback) { return $callback(); }
function db_exec($sql, $params = []) { return 1; }
function db_val($sql, $params = []) { return 3; }
function wallet_adjust($uid, $currency, $amount) {
    db_query("UPDATE `kolhoz_user` SET `rating` = '$amount' WHERE `id` = '$uid'");
    return $amount;
}
