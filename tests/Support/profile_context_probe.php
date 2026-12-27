<?php
// Автономная проверка на синтетических данных без подключения к базе.
final class ProfileProbe
{
    public static array $rows = [];
    public static int $queries = 0;
}
function db_row(string $sql, array $params = []): ?array
{
    ProfileProbe::$queries++;
    return array_shift(ProfileProbe::$rows);
}
require __DIR__ . '/../../inc/lib/profile_collective.php';
$results = [];
foreach ([[], [['id_collective' => 7], null], [['id_collective' => 7], ['id' => 7]]] as $rows) {
    ProfileProbe::$rows = $rows;
    ProfileProbe::$queries = 0;
    $results[] = [profile_collective(3), ProfileProbe::$queries];
}
foreach ([[], ['ku'=>['id'=>1], 'ank'=>['id'=>2], 'au'=>['id'=>3, 'pol'=>1, 'nick'=>'x']]] as $context) {
    $results[] = (static function (array $context): array {
        extract($context);
        http_response_code(200);
        ob_start();
        include __DIR__ . '/../../inc/user.php';
        return [http_response_code(), ob_get_clean()];
    })($context);
}
echo json_encode($results, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
