<?php
declare(strict_types=1);
require __DIR__.'/../test_db_guard.php';
require __DIR__.'/../../../inc/db.php';
require __DIR__.'/../../../inc/lib/pending_income.php';
db_connect(getenv('DB_HOST'),getenv('DB_USER'),getenv('DB_PASSWORD'),'kolhoz_test');
$mode=$argv[1]; $directory=$argv[2];
if ($mode === 'hold') {
    $amount=db_tx(static function () use ($directory): ?string {
        $amount=pending_income_take(3);
        file_put_contents($directory.'/ready', '1');
        $deadline=microtime(true)+10;
        while (!is_file($directory.'/release') && microtime(true)<$deadline) usleep(10000);
        if (!is_file($directory.'/release')) throw new RuntimeException('Нет сигнала освобождения');
        return $amount;
    });
} elseif ($mode === 'writer') {
    db_exec('UPDATE `kolhoz_user` SET `umoney` = ? WHERE `id` = ?', ['456',3]);
    $amount='written';
} else {
    $amount=pending_income_take(3);
}
echo $amount ?? 'none';
