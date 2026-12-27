<?php
declare(strict_types=1);

/** Состояние после действий страницы, в том числе прочитанной почты.
 * @return array<string,int>
 */
function navigation_counts(int $userId, int $level, int $time, int $status): array
{
    $ready = "(id_plant = 0 OR time_water <= ? OR time <= ? OR (time_soil <= ? AND soil = '0'))";
    $values = [$userId, $time, $time, $time, $userId, $userId];
    $columns = [
        "(SELECT COUNT(*) FROM kolhoz_ground WHERE id_user = ? AND $ready) AS farm",
        '(SELECT COUNT(*) FROM kolhoz_petground WHERE id_user = ? AND id_pet != 0 AND time_money2 >= 14400) AS pets',
        "(SELECT COUNT(*) FROM kolhoz_mail WHERE id_user = ? AND `read` = '0') AS mail",
    ];
    if ($level >= 10) {
        // Отображение значка и само число исторически имеют разные условия.
        $cellar = "(id_plant2 = 0 OR cultivator2 = '0' OR time <= ?)";
        $columns[] = "(SELECT IF(SUM($cellar), SUM($cellar OR time_water2 = ?), 0)
                       FROM kolhoz_polka2 WHERE id_user = ?) AS cellar";
        array_push($values, $time, $time, $time, $userId);
    }
    if ($level >= 20) {
        $columns[] = '(SELECT COUNT(*) FROM kolhoz_treeground WHERE id_user = ? AND id_pet != 0 AND time_money2 >= 14400) AS trees';
        $values[] = $userId;
    }
    if ($level >= 30) {
        $columns[] = "(SELECT COUNT(*) FROM kolhoz_ground_f WHERE id_user = ? AND $ready) AS ponds";
        array_push($values, $userId, $time, $time, $time);
    }
    if ($status > 0) {
        $columns[] = "(SELECT COUNT(*) FROM kolhoz_tikets WHERE `read` = '0') AS tickets";
        $columns[] = "(SELECT COUNT(*) FROM kolhoz_jalob WHERE `read` = '1') AS reviewed";
        $columns[] = "(SELECT COUNT(*) FROM kolhoz_jalob WHERE `read` = '0') AS pending";
    }
    return array_map('intval', db_row('SELECT '.implode(', ', $columns), $values) ?? []);
}
