<?php
// PERF-01: запускать только против выделенного kolhoz_test и DEBUG_PROFILE=1.
declare(strict_types=1);
if (getenv('DEBUG_PROFILE') !== '1' || getenv('DB_NAME') !== 'kolhoz_test') {
    fwrite(STDERR, "Нужны DEBUG_PROFILE=1 и DB_NAME=kolhoz_test.\n"); exit(1);
}
require __DIR__.'/../vendor/autoload.php';
require __DIR__.'/../tests/bootstrap.php';

require __DIR__.'/profile-shape.php';

$samples=5; $all=[]; $sections=[]; $walls=[];
$routes=['myfarm','mytreefarm','mypetfarm','warehouse','mycollective','chat','forum'];
HttpTestCase::resetDb();
$db=HttpTestCase::db();
$names=[];
$result=$db->query("SELECT TABLE_NAME,COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE()");
while ($row=$result->fetch_assoc()) { $names[strtolower($row['TABLE_NAME'])]=true; $names[strtolower($row['COLUMN_NAME'])]=true; }
foreach ($routes as $route) {
foreach (['t_novice','t_mid','t_rich'] as $nick) {
    HttpTestCase::resetDb();
    // В общей фикстуре новичок без колхоза. Для замера страницы нужен участник.
    if ($route === 'mycollective' && $nick === 't_novice') {
        HttpTestCase::db()->execute_query(
            'INSERT INTO kolhoz_collective_user (id_user, id_collective, status) VALUES (?, ?, ?)',
            [2, 1, 7]
        ) or throw new RuntimeException('Не удалось подготовить участника тестового колхоза.');
    }
    $jar=tempnam(sys_get_temp_dir(),'mf_profile_');
    try {
        $request=static function (string $route, ?array $post=null) use ($jar): array {
            $ch=curl_init(TEST_BASE.'/'.$route);
            curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_HEADER=>true,CURLOPT_FOLLOWLOCATION=>true,CURLOPT_COOKIEJAR=>$jar,CURLOPT_COOKIEFILE=>$jar,CURLOPT_TIMEOUT=>30]);
            if ($post!==null) { curl_setopt($ch,CURLOPT_POST,true); curl_setopt($ch,CURLOPT_POSTFIELDS,http_build_query($post)); }
            $raw=curl_exec($ch); if ($raw===false) throw new RuntimeException('HTTP запрос не выполнен.');
            $code=(int)curl_getinfo($ch,CURLINFO_RESPONSE_CODE); $size=(int)curl_getinfo($ch,CURLINFO_HEADER_SIZE);
            return [$code,substr($raw,0,$size),substr($raw,$size)];
        };
        [$code,,$body]=$request('?auth');
        if ($code!==200 || !preg_match('/name="t" value="([0-9a-f]{64})"/', $body,$token)) throw new RuntimeException('Не удалось получить CSRF.');
        [$code,,$body]=$request('?ok',['nick'=>$nick,'password'=>'test','t'=>$token[1]]);
        if ($code!==200 || str_contains($body,'name="password"')) throw new RuntimeException('Не выполнен вход анонимной фикстуры.');
        $request('?'.$route); // Прогрев выполняется до замера.
        for ($i=0; $i<$samples; $i++) {
            $response=null; $requestMs=0.0;
            $queries=(new QueryCounter())->capture(static function () use ($request,$route,&$response,&$requestMs): void { $start=hrtime(true); $response=$request('?'.$route); $requestMs=(hrtime(true)-$start)/1000000; });
            $walls[$route][$nick][]=$requestMs;
            if ($response[0]!==200 || !preg_match('/^X-Mobfarm-Profile:\s*([^\r\n]+)/mi',$response[1],$match)) throw new RuntimeException('Не получен безопасный заголовок профиля.');
            $decoded=base64_decode(trim($match[1]),true);
            $profile=$decoded===false ? null : json_decode($decoded,true);
            if (!is_array($profile)) throw new RuntimeException('Некорректный профиль.');
            foreach (['start_sess','head','start','tehnika','next_level','uhead','shop'] as $requiredModule) {
                if (!array_key_exists($requiredModule,$profile)) throw new RuntimeException('Не завершён обязательный участок профиля: '.$requiredModule);
            }
            $modules=['start_sess','head','start','tehnika','next_level','sadovnik','uhead','trofimm','workmans','shop'];
            foreach ($profile as $module=>$metrics) {
                if (!in_array($module,$modules,true) || !is_array($metrics) || !isset($metrics['queries'],$metrics['ms']) || !is_numeric($metrics['queries']) || !is_numeric($metrics['ms'])) throw new RuntimeException('Некорректные метрики.');
            }
            foreach ($modules as $module) {
                $metrics=$profile[$module] ?? ['queries'=>0,'ms'=>0];
                $sections[$route][$nick][$module]['queries'][]=(int)$metrics['queries'];
                $sections[$route][$nick][$module]['ms'][]=(float)$metrics['ms'];
            }
            $all[$route][$nick]['count'][]=count($queries);
            foreach ($queries as $sql) { $shape=profileShape($sql,$names); $all[$route][$nick]['top'][$shape]=($all[$route][$nick]['top'][$shape] ?? 0)+1; }
        }
    } finally { if (is_file($jar)) unlink($jar); }
}
}
function profileMedian(array $values): float { sort($values,SORT_NUMERIC); return (float)$values[intdiv(count($values),2)]; }
echo "# PERF-01: всегда подключаемые модули\n\n";
echo "Анонимная kolhoz_test; семь страниц, по одному прогреву и $samples последовательных замеров на игрока. Медианы времени включают вложенные вызовы. Счётчик модуля учитывает вызовы db_query, но не команды транзакций и прямые mysqli-вызовы; общий SQL измерен MySQL general_log отдельно. Время HTTP-запроса измеряется внутри интервала general_log. Значения SQL и параметры не выводятся.\n\n";
echo "Для страницы mycollective игрок t_novice добавлен в тестовый колхоз только на время замера.\n";
foreach ($routes as $route) {
echo "\n## Маршрут `$route`\n\n";
echo "| Модуль | novice SQL / мс | mid SQL / мс | rich SQL / мс |\n|---|---:|---:|---:|\n";
foreach (['start_sess','head','start','tehnika','next_level','sadovnik','uhead','trofimm','workmans','shop'] as $module) {
    $cells=[];
    foreach (['t_novice','t_mid','t_rich'] as $nick) $cells[]=sprintf('%.0f / %.3f',profileMedian($sections[$route][$nick][$module]['queries'] ?? [0]),profileMedian($sections[$route][$nick][$module]['ms'] ?? [0]));
    echo '| `'.$module.'` | '.implode(' | ',$cells)." |\n";
}
foreach (['t_novice','t_mid','t_rich'] as $nick) {
    echo "\n## $nick\n\n";
    printf("Медиана general_log: %.0f SQL; HTTP-запрос: %.3f мс.\n\n",profileMedian($all[$route][$nick]['count']),profileMedian($walls[$route][$nick]));
    arsort($all[$route][$nick]['top']); echo "| Шаблон без значений | Количество за $samples запросов |\n|---|---:|\n";
    foreach (array_slice($all[$route][$nick]['top'],0,10,true) as $shape=>$count) echo '| `'.str_replace(['|','`'],['\\|',''],$shape).'` | '.$count." |\n";
}
}
