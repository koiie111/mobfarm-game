<?php
// Только чтение справочников; код игры и игровые данные не подключаются.
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

require_once __DIR__.'/../inc/lib/catalog_image.php';

try {
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $db = new mysqli(getenv('DB_HOST'), getenv('DB_USER'), getenv('DB_PASSWORD'), getenv('DB_NAME'));
    $db->set_charset('utf8mb4');
    // Пути из seat/soil/buy_*/presents/functions, шахт и hw/uw/mywork.
    $catalogs = [
        'kolhoz_plant' => ['images/plants/%s.png'],
        'kolhoz_plant2' => ['images/recipes/%s.png'],
        'kolhoz_plant_sh' => ['images/shaht/%s.png'],
        'kolhoz_pet' => ['images/pets/%s.png'],
        'kolhoz_tree' => ['images/trees/%s.png'],
        'kolhoz_soil' => ['images/soils/%s.png'],
        'kolhoz_soil2' => ['images/soils/%s.png'],
        'kolhoz_soil_sh' => ['images/shaht/fd6.png'],
        'kolhoz_fish' => ['images/fish/%s.png'],
        'kolhoz_korm' => ['images/soils/korm%s.png'],
        'kolhoz_gift' => ['images/gifts/%s.png'],
        'kolhoz_smiles' => ['images/smiles/%s'],
        'kolhoz_works' => ['images/works/%s.png'],
    ];
    $checked = 0;
    $missing = 0;
    foreach ($catalogs as $table => $patterns) {
        // Таблицы и колонки задаются только этим белым списком.
        $field = $table === 'kolhoz_smiles' ? 'img' : 'id';
        $rows = $db->query("SELECT `id`, `$field` AS `image` FROM `$table` ORDER BY `id`");
        foreach ($rows as $row) {
            foreach ($patterns as $pattern) {
                $path = sprintf($pattern, $row['image']);
                ++$checked;
                // Служебный файл не может считаться картинкой, даже если он есть на диске.
                $safe = $field !== 'img' || catalog_smile_image($row['image']) === $path;
                $file = __DIR__ . '/../' . $path;
                if (!$safe || !is_file($file) || !getimagesize($file)) {
                    ++$missing;
                    echo "$table #{$row['id']}: $path\n";
                }
            }
        }
    }
    echo "Проверено: $checked; отсутствует: $missing\n";
    echo "Проверены локальные справочники. Загрузки игроков и архивные модули не проверяются.\n";
    // 1 — пропуски контента, 2 — ошибка выполнения, 0 — все файлы есть.
    exit($missing > 0 ? 1 : 0);
} catch (Throwable $error) {
    // Не выводим исключение подключения: оно может содержать реквизиты БД.
    fwrite(STDERR, "Не удалось проверить картинки: проверьте доступ к БД и схему справочников.\n");
    exit(2);
}
