<?php
declare(strict_types=1);

/** Request-local only: one query for authors and reply targets of the current page.
 * @param list<array<int|string,mixed>> $messages
 * @param list<string> $fields
 * @return array<int,array<string,mixed>>
 */
function message_author_rows(array $messages, array $fields=['id_user','otvet']): array
{
    foreach ($fields as $field) if (!in_array($field,['id_user','otvet','id_kont'],true)) throw new InvalidArgumentException('Invalid author field.');
    $ids=[];
    foreach ($messages as $message) {
        foreach ($fields as $key) {
            $id=(int)($message[$key] ?? 0);
            if ($id>0) $ids[$id]=$id;
        }
    }
    if (!$ids) return [];
    $marks=implode(',',array_fill(0,count($ids),'?'));
    $rows=db_all("SELECT `id`,`nick`,`status`,`date_last`,`elysium_open`,`color_nick`,`plat_rol_time`,`plat_rol`,`pol`,`level`,`iconka` FROM `kolhoz_user` WHERE `id` IN ($marks)",array_values($ids));
    $authors=[];
    foreach ($rows as $row) $authors[(int)$row['id']]=$row;
    return $authors;
}
