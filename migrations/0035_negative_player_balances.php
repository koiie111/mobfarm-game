<?php
// BUG-20: при остановленной записи исправить отрицательные остатки, сохранив точный аудит.
return static function (mysqli $db): void {
    $mode=(new mysqli_driver())->report_mode;
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    try {
        if (getenv('MIGRATION_NUMERIC_WRITES_STOPPED')!=='1' || getenv('MIGRATION_NUMERIC_BACKUP_VERIFIED')!=='1') throw new RuntimeException('BUG-20: stop writes and verify a backup first.');
        $table=$db->query("SELECT ENGINE,TABLE_TYPE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='kolhoz_user'")->fetch_assoc();
        if (!$table || $table['TABLE_TYPE']!=='BASE TABLE' || $table['ENGINE']!=='InnoDB') throw new RuntimeException('BUG-20: kolhoz_user must be InnoDB.');
        $id=$db->query("SELECT COLUMN_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='kolhoz_user' AND COLUMN_NAME='id'")->fetch_assoc();
        if (!$id || $id['COLUMN_TYPE']!=='int') throw new RuntimeException('BUG-20: unsupported player identifier.');
        $playerPrimary=$db->query("SELECT COLUMN_NAME,SUB_PART FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='kolhoz_user' AND INDEX_NAME='PRIMARY' ORDER BY SEQ_IN_INDEX")->fetch_all(MYSQLI_ASSOC);
        if (count($playerPrimary)!==1 || $playerPrimary[0]['COLUMN_NAME']!=='id' || $playerPrimary[0]['SUB_PART']!==null) throw new RuntimeException('BUG-20: unsupported player key.');
        $fields=['money'=>6,'rubies'=>6,'euro'=>0,'zkl'=>0,'almaz'=>0];
        foreach ($fields as $field=>$scale) {
            $column=$db->execute_query("SELECT COLUMN_TYPE,DATA_TYPE,NUMERIC_PRECISION,NUMERIC_SCALE,IS_NULLABLE,COLUMN_DEFAULT FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='kolhoz_user' AND COLUMN_NAME=?",[$field])->fetch_assoc();
            if (!$column || $column['COLUMN_TYPE']!=='decimal(65,'.$scale.')' || $column['DATA_TYPE']!=='decimal' || (int)$column['NUMERIC_PRECISION']!==65 || (int)$column['NUMERIC_SCALE']!==$scale || $column['IS_NULLABLE']!=='NO' || (string)$column['COLUMN_DEFAULT']!=='0'.($scale?'.'.str_repeat('0',$scale):'')) throw new RuntimeException("BUG-20: incompatible kolhoz_user.$field; no balances changed.");
        }
        $existing=$db->query("SELECT ENGINE,TABLE_TYPE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='player_balance_correction_log'")->fetch_assoc();
        if (!$existing) {
            $db->query("CREATE TABLE player_balance_correction_log (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, player_id INT NOT NULL, currency VARCHAR(16) CHARACTER SET ascii COLLATE ascii_bin NOT NULL, previous_value VARCHAR(80) CHARACTER SET ascii COLLATE ascii_bin NOT NULL, corrected_at BIGINT UNSIGNED NOT NULL, KEY player_currency (player_id,currency)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            if (mysqli_warning_count($db)) throw new RuntimeException('BUG-20: audit table CREATE produced warnings.');
            $existing=['ENGINE'=>'InnoDB','TABLE_TYPE'=>'BASE TABLE'];
        }
        if ($existing['ENGINE']!=='InnoDB' || $existing['TABLE_TYPE']!=='BASE TABLE') throw new RuntimeException('BUG-20: incompatible audit table.');
        $expected=['id'=>'bigint unsigned','player_id'=>'int','currency'=>'varchar(16)','previous_value'=>'varchar(80)','corrected_at'=>'bigint unsigned'];
        $columns=$db->query("SELECT COLUMN_NAME,COLUMN_TYPE,IS_NULLABLE,EXTRA,CHARACTER_SET_NAME,COLLATION_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='player_balance_correction_log'")->fetch_all(MYSQLI_ASSOC);
        $columns=array_column($columns,null,'COLUMN_NAME');
        if (count($columns)!==count($expected)) throw new RuntimeException('BUG-20: incompatible audit columns.');
        foreach ($expected as $name=>$type) {
            $c=$columns[$name]??null;
            if (!$c || $c['COLUMN_TYPE']!==$type || $c['IS_NULLABLE']!=='NO' || $c['EXTRA']!==($name==='id'?'auto_increment':'') || (in_array($name,['currency','previous_value'],true) && ($c['CHARACTER_SET_NAME']!=='ascii' || $c['COLLATION_NAME']!=='ascii_bin'))) throw new RuntimeException('BUG-20: incompatible audit columns.');
        }
        $primary=$db->query("SELECT COLUMN_NAME,SUB_PART,SEQ_IN_INDEX FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='player_balance_correction_log' AND INDEX_NAME='PRIMARY' ORDER BY SEQ_IN_INDEX")->fetch_all(MYSQLI_ASSOC);
        if (count($primary)!==1 || $primary[0]['COLUMN_NAME']!=='id' || $primary[0]['SUB_PART']!==null) throw new RuntimeException('BUG-20: incompatible audit primary key.');
        if ((int)$db->query("SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='player_balance_correction_log' AND INDEX_NAME<>'PRIMARY' AND NON_UNIQUE=0")->fetch_row()[0]!==0) throw new RuntimeException('BUG-20: audit table has unexpected uniqueness constraints.');
        if ((int)$db->query("SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA=DATABASE() AND TABLE_NAME='player_balance_correction_log' AND CONSTRAINT_TYPE IN ('CHECK','FOREIGN KEY')")->fetch_row()[0]!==0) throw new RuntimeException('BUG-20: audit table has unexpected constraints.');
        if ((int)$db->query("SELECT COUNT(*) FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA=DATABASE() AND EVENT_OBJECT_TABLE IN ('player_balance_correction_log','kolhoz_user')")->fetch_row()[0]!==0) throw new RuntimeException('BUG-20: correction tables must not have triggers.');
        $db->begin_transaction();
        try {
            foreach ($fields as $field=>$scale) {
                $db->execute_query("INSERT INTO player_balance_correction_log (player_id,currency,previous_value,corrected_at) SELECT id,?,CAST(`$field` AS CHAR),UNIX_TIMESTAMP() FROM kolhoz_user WHERE `$field`<0",[$field]);
                if (mysqli_warning_count($db)) throw new RuntimeException('BUG-20: audit INSERT warning.');
                $count=$db->affected_rows;
                $db->query("UPDATE kolhoz_user SET `$field`=0 WHERE `$field`<0");
                if (mysqli_warning_count($db) || $db->affected_rows!==$count) throw new RuntimeException('BUG-20: correction mismatch or warning.');
            }
            $db->commit();
        } catch (Throwable $e) {$db->rollback(); throw $e;}
    } finally {mysqli_report($mode);}
};
