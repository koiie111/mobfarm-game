<?php
// Синтетическое наполнение только одноразовой анонимной kolhoz_test.
declare(strict_types=1);
if (getenv('DB05_ISOLATED') !== '1' || getenv('DB_NAME') !== 'kolhoz_test' || getenv('DB_HOST') !== 'db') {
    throw new RuntimeException('Нужен отдельный стенд DB05_ISOLATED и БД kolhoz_test.');
}
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$db = new mysqli('db', 'kolhoz', (string)getenv('DB_PASSWORD'), 'kolhoz_test');
$db->set_charset('utf8mb4');
$db->query("SET SESSION sql_mode=''");
$marker = $db->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='db05_ephemeral_marker'")->fetch_row();
if ((int)$marker[0] !== 1) throw new RuntimeException('Нет маркера одноразовой БД.');
$digits = '(SELECT 0 n UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9)';
$seq = "SELECT 1+a.n+10*b.n+100*c.n+1000*d.n AS n FROM $digits a CROSS JOIN $digits b CROSS JOIN $digits c CROSS JOIN $digits d WHERE 1+a.n+10*b.n+100*c.n+1000*d.n <= 3000";
$columns = [];
$r = $db->query("SELECT COLUMN_NAME, EXTRA FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='kolhoz_user' ORDER BY ORDINAL_POSITION");
while ($row = $r->fetch_assoc()) {
    if (str_contains($row['EXTRA'], 'auto_increment') || str_contains($row['EXTRA'], 'GENERATED')) continue;
    $columns[] = $row['COLUMN_NAME'];
}
$names = array_map(static fn($name) => '`'.$name.'`', $columns);
$values = array_map(static fn($name) => match ($name) {
    'nick' => "CONCAT('synthetic', seq.n)",
    'email' => "CONCAT('synthetic', seq.n, '@example.test')",
    default => 'u.`'.$name.'`',
}, $columns);
$db->query('INSERT INTO kolhoz_user ('.implode(',', $names).') SELECT '.implode(',', $values)." FROM kolhoz_user u CROSS JOIN ($seq) seq WHERE u.id=4");
$tables = ['kolhoz_ground','kolhoz_ground_f','kolhoz_polka2','kolhoz_petground','kolhoz_treeground','kolhoz_warehouse','kolhoz_collective_user','kolhoz_ban','jurnal','kolhoz_mail','kolhoz_gifts'];
foreach ($tables as $table) {
    $db->query("INSERT INTO `$table` (`id_user`) SELECT 10000+n FROM ($seq) seq");
    $count = (int)$db->query("SELECT COUNT(*) FROM `$table`")->fetch_row()[0];
    if ($count <= 1000) throw new RuntimeException('Недостаточно строк: '.$table);
    echo "$table: $count\n";
}
echo 'kolhoz_user: '.(int)$db->query('SELECT COUNT(*) FROM kolhoz_user')->fetch_row()[0]."\n";
