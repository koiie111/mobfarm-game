<?php
// DB-06: дневные итоги для записей старше срока подробного хранения.
return function (mysqli $db): void {
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $tables = [
        'kolhoz_collective_rating_day' => [
            'columns' => ['id_user','id_collective','day','count'],
            'definition' => 'id_user INT NOT NULL, id_collective INT NOT NULL, day INT UNSIGNED NOT NULL, `count` DECIMAL(65,0) NOT NULL DEFAULT 0, PRIMARY KEY (id_user,id_collective,day)',
        ],
        'kolhoz_collective_cash_day' => [
            'columns' => ['id_user','id_collective','type','day','count'],
            'definition' => "id_user INT NOT NULL, id_collective INT NOT NULL, type ENUM('rubies','money') NOT NULL, day INT UNSIGNED NOT NULL, `count` DECIMAL(65,0) NOT NULL DEFAULT 0, PRIMARY KEY (id_user,id_collective,type,day)",
        ],
    ];
    foreach ($tables as $name => $spec) {
        $table = $db->execute_query('SELECT ENGINE,TABLE_TYPE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?', [$name])->fetch_assoc();
        if ($table === null) continue;
        if ($table['ENGINE'] !== 'InnoDB' || $table['TABLE_TYPE'] !== 'BASE TABLE') throw new RuntimeException("DB-06: неожиданная таблица $name");
        $cols = $db->execute_query('SELECT COLUMN_NAME,COLUMN_TYPE,IS_NULLABLE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? ORDER BY ORDINAL_POSITION', [$name])->fetch_all(MYSQLI_ASSOC);
        if (array_column($cols, 'COLUMN_NAME') !== $spec['columns']) throw new RuntimeException("DB-06: неожиданные столбцы $name");
        $types = $name === 'kolhoz_collective_cash_day' ? ['int','int',"enum('rubies','money')",'int unsigned','decimal(65,0)'] : ['int','int','int unsigned','decimal(65,0)'];
        if (array_column($cols, 'COLUMN_TYPE') !== $types || array_unique(array_column($cols, 'IS_NULLABLE')) !== ['NO']) throw new RuntimeException("DB-06: неожиданные типы $name");
        $triggers = $db->execute_query('SELECT COUNT(*) FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA=DATABASE() AND EVENT_OBJECT_TABLE=?', [$name])->fetch_row()[0];
        if ((int)$triggers !== 0) throw new RuntimeException("DB-06: unexpected trigger $name");
        $otherUnique = $db->execute_query("SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND NON_UNIQUE=0 AND INDEX_NAME<>'PRIMARY'", [$name])->fetch_row()[0];
        if ((int)$otherUnique !== 0) throw new RuntimeException("DB-06: unexpected unique index $name");
        $pk = $db->execute_query("SELECT COLUMN_NAME FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND INDEX_NAME='PRIMARY' ORDER BY SEQ_IN_INDEX", [$name])->fetch_all(MYSQLI_ASSOC);
        if (array_column($pk, 'COLUMN_NAME') !== array_slice($spec['columns'], 0, -1)) throw new RuntimeException("DB-06: неожиданный первичный ключ $name");
    }
    foreach ($tables as $name => $spec) {
        $db->query("CREATE TABLE IF NOT EXISTS `$name` ({$spec['definition']}) ENGINE=InnoDB");
    }
};
