<?php
declare(strict_types=1);

/** Инициализирует день двойного опыта и возвращает признак текущего дня.
 * @param array<array-key,mixed> $ku
 */
function tick_double_experience(array &$ku): bool
{
if($ku['expdouble']==NULL){
$rand = random_int(1,7);
if($rand==1)$day = 'Mon';
elseif($rand==2)$day = 'Tue';
elseif($rand==3)$day = 'Wed';
elseif($rand==4)$day = 'Thu';
elseif($rand==5)$day = 'Fri';
elseif($rand==6)$day = 'Sat';
else $day='Sun';
db_querll("UPDATE `kolhoz_user` SET `expdouble` = '$day' WHERE `id` = '$ku[id]'");
$ku['expdouble'] = $day;
}

return $ku['expdouble']==date("D");

}
