<?php
declare(strict_types=1);

// Меняем только четыре исходные пары. Служебные файлы и правки администраторов не трогаем.
return static function (mysqli $db): void {
    $db->begin_transaction();
    try {
        foreach ([
            [145, 'sss.php', 'sss.php', '.подсолнух.', 'sunflower.png'],
            [146, '../../sss.php', 'sss.php', '.пчёлка.', 'honeybee.png'],
            [147, '.htaccess', '.htaccess', '.клубничка.', 'strawberry.png'],
            [148, 'sbs.php', 'sbs.php', '.щенок.', 'puppy.png'],
        ] as [$id, $oldName, $oldFile, $name, $file]) {
            if (!$db->execute_query(
                'UPDATE kolhoz_smiles SET name=?, img=? WHERE id=? AND CAST(name AS BINARY)=? AND CAST(img AS BINARY)=?',
                [$name, $file, $id, $oldName, $oldFile]
            ) || $db->warning_count) {
                throw new RuntimeException('Не удалось обновить смайл №'.$id);
            }
        }
        $db->commit();
    } catch (Throwable $e) {
        $db->rollback();
        throw $e;
    }
};
