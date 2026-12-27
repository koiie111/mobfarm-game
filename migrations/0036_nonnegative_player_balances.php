<?php
// BUG-20 / DB-04.05: ограничения следуют за аудитом и не скрывают исходный долг.
return static function (mysqli $db): void {
    $mode=(new mysqli_driver())->report_mode;
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    try {
        if (getenv('MIGRATION_NUMERIC_WRITES_STOPPED')!=='1' || getenv('MIGRATION_NUMERIC_BACKUP_VERIFIED')!=='1') throw new RuntimeException('DB-04: stop writes and verify a backup first.');
        $table=$db->query("SELECT ENGINE,TABLE_TYPE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='kolhoz_user'")->fetch_assoc();
        if (!$table || $table['TABLE_TYPE']!=='BASE TABLE' || $table['ENGINE']!=='InnoDB') throw new RuntimeException('DB-04: kolhoz_user must be InnoDB.');
        $audit=$db->query("SELECT ENGINE,TABLE_TYPE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='player_balance_correction_log'")->fetch_assoc();
        if (!$audit || $audit['ENGINE']!=='InnoDB' || $audit['TABLE_TYPE']!=='BASE TABLE') throw new RuntimeException('DB-04: audited correction must be prepared first.');
        $fields=['money'=>6,'rubies'=>6,'euro'=>0,'zkl'=>0,'almaz'=>0];
        $pending=[];
        foreach ($fields as $field=>$scale) {
            $column=$db->execute_query("SELECT COLUMN_TYPE,DATA_TYPE,NUMERIC_PRECISION,NUMERIC_SCALE,IS_NULLABLE,COLUMN_DEFAULT FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='kolhoz_user' AND COLUMN_NAME=?",[$field])->fetch_assoc();
            if (!$column || $column['COLUMN_TYPE']!=='decimal(65,'.$scale.')' || $column['DATA_TYPE']!=='decimal' || (int)$column['NUMERIC_PRECISION']!==65 || (int)$column['NUMERIC_SCALE']!==$scale || $column['IS_NULLABLE']!=='NO' || (string)$column['COLUMN_DEFAULT']!=='0'.($scale?'.'.str_repeat('0',$scale):'')) throw new RuntimeException("DB-04: incompatible kolhoz_user.$field.");
            if ((int)$db->query("SELECT COUNT(*) FROM kolhoz_user WHERE `$field`<0")->fetch_row()[0]!==0) throw new RuntimeException("DB-04: negative kolhoz_user.$field requires audited correction first.");
            $name='ck_user_'.$field.'_nonnegative';
            $check=$db->execute_query("SELECT c.CHECK_CLAUSE,t.ENFORCED FROM information_schema.CHECK_CONSTRAINTS c JOIN information_schema.TABLE_CONSTRAINTS t ON c.CONSTRAINT_SCHEMA=t.CONSTRAINT_SCHEMA AND c.CONSTRAINT_NAME=t.CONSTRAINT_NAME WHERE t.CONSTRAINT_SCHEMA=DATABASE() AND t.TABLE_NAME='kolhoz_user' AND t.CONSTRAINT_NAME=? AND t.CONSTRAINT_TYPE='CHECK'",[$name])->fetch_assoc();
            if ($check) {
                $normalized=strtoupper(str_replace(['`',' ','(',')',"\n","\r","\t"],'',$check['CHECK_CLAUSE']));
                if ($normalized!==strtoupper($field).'>=0' || $check['ENFORCED']!=='YES') throw new RuntimeException("DB-04: incompatible CHECK $name.");
            } else $pending[]="ADD CONSTRAINT `$name` CHECK (`$field` >= 0)";
        }
        if ($pending) {
            $db->query('ALTER TABLE kolhoz_user '.implode(', ',$pending));
            if (mysqli_warning_count($db)) throw new RuntimeException('DB-04: ALTER warning; inspect schema and backup before retrying.');
        }
    } finally {mysqli_report($mode);}
};
