<?php
// DB-04.02: очистка числовых данных перед сменой типов колонок (DB-04.03, DB-04.04).
//
// Список колонок взят из отчёта reports/column-types.md (числовые данные в varchar/text).
// 1. Пустая строка '' → '0'. Такой же результат уже даёт нормализация при загрузке
//    пользователя в inc/start_sess.php, поэтому поведение игры не меняется.
// 2. Числовые строки, включая дроби и научную нотацию, не изменяются:
//    точный тип и допустимый диапазон проверяются отдельными миграциями.
// 3. Нечисловой мусор не изменяется: id и значения пишутся в лог миграции, чтобы
//    DB-04.03/DB-04.04 не потеряли данные молча. Путь к логу — переменная окружения
//    MIGRATION_LOG, по умолчанию <tmp>/migration_0006_data_cleaning.log. Лог не входит
//    в репозиторий (в нём только числовые колонки, без личных данных).
// Идемпотентна: повторный запуск ничего не меняет.
// Откат: восстановление из бэкапа (OPS-03); '' и '0' в коде неразличимы.
return function (mysqli $db): void {
	// table => колонки, которые позже станут BIGINT/INT (DB-04.03, DB-04.04)
	$columns = [
		'kolhoz_fishing' => ['info'],
		'kolhoz_jalob' => ['id_user', 'id_jalob', 'id_who', 'read'],
		'kolhoz_level' => ['level', 'rating'],
		'kolhoz_pet' => ['rating'],
		'kolhoz_tikets' => ['id_user', 'id_who', 'read'],
		'kolhoz_tree' => ['rating'],
		'kolhoz_user' => [
			'gardener', 'garden_time', 'trofim', 'trofim_time',
		],
	];

	$number = '^[+-]?([0-9]+([.][0-9]*)?|[.][0-9]+)([eE][+-]?[0-9]+)?$';
	$logPath = getenv('MIGRATION_LOG') ?: rtrim(sys_get_temp_dir(), '/') . '/migration_0006_data_cleaning.log';
	$log = [];
	$empties = 0;

	$hasColumn = static function (string $table, string $column) use ($db): bool {
		$res = $db->execute_query(
			'SELECT 1 FROM information_schema.COLUMNS
			 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?',
			[$table, $column]
		);
		if (!$res instanceof mysqli_result) {
			throw new RuntimeException('Не удалось прочитать структуру ' . $table . ': ' . $db->error);
		}
		$found = $res->num_rows > 0;
		$res->free();

		return $found;
	};

	$db->begin_transaction();
	try {
		foreach ($columns as $table => $cols) {
			$t = '`' . str_replace('`', '``', $table) . '`';
			foreach ($cols as $col) {
				if (!$hasColumn($table, $col)) {
					// урезанная схема (например, тестовая): колонки нет — пропускаем
					continue;
				}
				$c = '`' . str_replace('`', '``', $col) . '`';

				// 1. пустые строки → '0'
				if (!$db->execute_query("UPDATE $t SET $c = '0' WHERE $c = ''")) {
					throw new RuntimeException("Не удалось заменить пустые строки в $table.$col: " . $db->error);
				}
				$changed = $db->affected_rows;
				$empties += $changed;

				if ($changed > 0) {
					echo "  $table.$col: приведено пустых значений: $changed\n";
				}

				// 3. мусор — только в лог, значения остаются как есть
				$idCol = $hasColumn($table, 'id') ? '`id`' : null;
				$select = $idCol === null ? "SELECT $c AS val FROM $t" : "SELECT $idCol AS id, $c AS val FROM $t";
				$bad = $db->execute_query($select . ' WHERE ' . $c . ' NOT REGEXP ?', [$number]);
				if (!$bad instanceof mysqli_result) {
					throw new RuntimeException("Не удалось прочитать $table.$col: " . $db->error);
				}
				while ($row = $bad->fetch_assoc()) {
					$where = $idCol === null ? '' : ' id=' . $row['id'];
					$value = mb_substr((string)$row['val'], 0, 200);
					$log[] = $table . '.' . $col . $where . ' значение="' . $value . '"';
				}
				$bad->free();
			}
		}
		$db->commit();
	} catch (Throwable $e) {
		$db->rollback();
		throw $e;
	}

	if ($log) {
		$header = 'Миграция 0006 (DB-04.02), ' . date('c') . ': нечисловые значения оставлены без изменений' . PHP_EOL;
		if (file_put_contents($logPath, $header . implode(PHP_EOL, $log) . PHP_EOL, FILE_APPEND) === false) {
			throw new RuntimeException("Не удалось записать лог миграции в $logPath");
		}
		echo '  нечисловых значений: ' . count($log) . ", лог: $logPath\n";
	}
	echo "  пустых строк заменено на 0: $empties\n";
};
