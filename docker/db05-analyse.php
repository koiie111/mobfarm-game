<?php
// Разбор журнала только временной анонимной БД: значения SQL не выводятся.
declare(strict_types=1);
require __DIR__.'/profile-shape.php';
if (getenv('DB05_ISOLATED') !== '1' || getenv('DB_NAME') !== 'kolhoz_test' || getenv('DB_HOST') !== 'db') throw new RuntimeException('Нужен отдельный стенд DB05_ISOLATED.');
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$db = new mysqli('db', 'root', (string)getenv('DB_ROOT_PASSWORD'), 'kolhoz_test');
$db->set_charset('utf8mb4');
if ((int)$db->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='db05_ephemeral_marker'")->fetch_row()[0] !== 1) throw new RuntimeException('Нет маркера одноразовой БД.');
$names=[]; $sizes=[];
$r=$db->query("SELECT table_name,column_name FROM information_schema.columns WHERE table_schema=DATABASE()");
while ($row=$r->fetch_row()) { $names[strtolower($row[0])]=true; $names[strtolower($row[1])]=true; }
$r=$db->query("SELECT table_name FROM information_schema.tables WHERE table_schema=DATABASE() AND table_type='BASE TABLE'");
while ($row=$r->fetch_row()) { $table=$row[0]; $sizes[$table]=(int)$db->query('SELECT COUNT(*) FROM `'.str_replace('`','``',$table).'`')->fetch_row()[0]; }
$r=$db->query("SELECT CONVERT(sql_text USING utf8mb4) AS sql_text, rows_examined FROM mysql.slow_log WHERE db='kolhoz_test' AND user_host LIKE 'kolhoz%'");
$groups=[];
while ($row=$r->fetch_assoc()) {
    $sql=trim($row['sql_text']);
    if (!preg_match('/^(SELECT|UPDATE|DELETE|INSERT|REPLACE)\b/i', $sql)) continue;
    $shape=profileShape($sql,$names);
    if (!isset($groups[$shape])) $groups[$shape]=['count'=>0,'scanned'=>0,'sql'=>[]];
    $groups[$shape]['count']++; $groups[$shape]['scanned']+=(int)$row['rows_examined'];
    $groups[$shape]['sql'][$sql]=true;
}
$fail=0;
foreach (['count'=>'по частоте','scanned'=>'по просмотренным строкам'] as $metric=>$label) {
    uasort($groups,static fn($a,$b)=>$b[$metric]<=>$a[$metric]);
    $top=array_slice($groups,0,20,true);
    echo "Рейтинг $label:\n";
foreach ($top as $shape=>$entry) {
    $plans=[]; $errors=0;
    foreach (array_keys($entry['sql']) as $sql) {
        try {
            $result=$db->query('EXPLAIN '.$sql);
            while ($plan=$result->fetch_assoc()) {
                $table=$plan['table'] ?? '-'; $type=$plan['type'] ?? '-'; $key=$plan['key'] ?? '-';
                $size=$sizes[$table] ?? null;
                $signature=$table.' / '.$type.' / '.$key.' / '.($size === null ? '?' : $size);
                $plans[$signature]=true;
                if ($type === 'ALL' && ($size === null || $size>1000)) $fail++;
            }
        } catch (mysqli_sql_exception $e) { $errors++; $fail++; }
    }
    printf("%d вызовов, %d просмотрено, %d вариантов: %s\n",$entry['count'],$entry['scanned'],count($entry['sql']),$shape);
    foreach (array_keys($plans) as $plan) echo "  $plan\n";
    if ($errors) echo "  ОШИБОК EXPLAIN: $errors\n";
}
if (count($top)!==20) $fail++;
}
echo "Нарушения/ошибки: $fail\n";
if ($fail) exit(1);
