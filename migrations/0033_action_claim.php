<?php
// ECO-06: журнал использованных действий хранит только хеш, без самого токена.
return static function (mysqli $db): void {
    $mode=(new mysqli_driver())->report_mode;
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    try {
        $table=$db->query("SELECT ENGINE,TABLE_TYPE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='kolhoz_action_claim'")->fetch_assoc();
        if (!$table) {
            $db->query("CREATE TABLE kolhoz_action_claim (
                token_hash BINARY(32) NOT NULL,
                user_id INT UNSIGNED NOT NULL,
                scope VARCHAR(128) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL,
                expires INT UNSIGNED NOT NULL,
                PRIMARY KEY (token_hash), KEY expiry (expires)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin");
            if ($db->warning_count) throw new RuntimeException('ECO-06: создание таблицы вызвало предупреждения; проверьте её перед повтором.');
            return;
        }
        $bad=static function (): never {throw new RuntimeException('ECO-06: несовместимая kolhoz_action_claim; существующие данные не изменены.');};
        if ($table['TABLE_TYPE']!=='BASE TABLE' || $table['ENGINE']!=='InnoDB') $bad();
        $columns=$db->query("SELECT COLUMN_NAME,COLUMN_TYPE,IS_NULLABLE,COLUMN_DEFAULT,EXTRA,GENERATION_EXPRESSION,CHARACTER_SET_NAME,COLLATION_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='kolhoz_action_claim'")->fetch_all(MYSQLI_ASSOC);
        $columns=array_column($columns,null,'COLUMN_NAME');
        $expected=['token_hash'=>'binary(32)','user_id'=>'int unsigned','scope'=>'varchar(128)','expires'=>'int unsigned'];
        if (count($columns)!==count($expected)) $bad();
        foreach ($expected as $name=>$type) {
            $column=$columns[$name]??null;
            if (!$column || $column['COLUMN_TYPE']!==$type || $column['IS_NULLABLE']!=='NO' || $column['COLUMN_DEFAULT']!==null || $column['EXTRA']!=='' || $column['GENERATION_EXPRESSION']!=='') $bad();
            if ($name==='scope' && ($column['CHARACTER_SET_NAME']!=='utf8mb4' || $column['COLLATION_NAME']!=='utf8mb4_bin')) $bad();
        }
        $indexes=$db->query("SELECT INDEX_NAME,NON_UNIQUE,SEQ_IN_INDEX,COLUMN_NAME,SUB_PART,IS_VISIBLE FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='kolhoz_action_claim' ORDER BY INDEX_NAME,SEQ_IN_INDEX")->fetch_all(MYSQLI_ASSOC);
        $byName=[];
        foreach ($indexes as $index) $byName[$index['INDEX_NAME']][]=$index;
        $primary=$byName['PRIMARY']??[];
        if (count($primary)!==1 || $primary[0]['COLUMN_NAME']!=='token_hash' || $primary[0]['SUB_PART']!==null || $primary[0]['IS_VISIBLE']!=='YES') $bad();
        $hasExpiry=false;
        foreach ($byName as $name=>$items) {
            if ($name!=='PRIMARY' && (int)$items[0]['NON_UNIQUE']!==1) $bad();
            if ($name!=='PRIMARY' && $items[0]['COLUMN_NAME']==='expires' && $items[0]['SUB_PART']===null && $items[0]['IS_VISIBLE']==='YES') $hasExpiry=true;
        }
        if (!$hasExpiry) $bad();
        foreach (['TRIGGERS'=>'EVENT_OBJECT_TABLE','REFERENTIAL_CONSTRAINTS'=>'TABLE_NAME','CHECK_CONSTRAINTS'=>null] as $kind=>$column) {
            // Ограничения CHECK проверяются ниже через TABLE_CONSTRAINTS.
            if ($column===null) continue;
            $schema=$kind==='TRIGGERS'?'TRIGGER_SCHEMA':'CONSTRAINT_SCHEMA';
            if ((int)$db->query("SELECT COUNT(*) FROM information_schema.$kind WHERE $schema=DATABASE() AND $column='kolhoz_action_claim'")->fetch_row()[0]!==0) $bad();
        }
        if ((int)$db->query("SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA=DATABASE() AND TABLE_NAME='kolhoz_action_claim' AND CONSTRAINT_TYPE='CHECK'")->fetch_row()[0]!==0) $bad();
    } finally {mysqli_report($mode);}
};
