<?php
// Слой доступа к БД на mysqli (замена удалённого расширения mysql_*).
// Одно глобальное соединение, поведение функций повторяет старые mysql_*.

mysqli_report(MYSQLI_REPORT_OFF); // как раньше: ошибки запросов не бросают исключения

function db_connect($host, $user, $password, $name){
	global $db;
	// переменные окружения (docker) приоритетнее config.local.php
	$host = getenv('DB_HOST') ?: $host;
	$user = getenv('DB_USER') ?: $user;
	$password = getenv('DB_PASSWORD') !== false ? getenv('DB_PASSWORD') : $password;
	$name = getenv('DB_NAME') ?: $name;
	// Тестовый процесс не может выйти из анонимной БД даже после изменения окружения.
	$testDatabase = defined('TEST_DB_NAME') ? constant('TEST_DB_NAME') : null;
	if($testDatabase !== null && $name !== $testDatabase){
		throw new LogicException('Тестовое подключение к основной БД запрещено');
	}
	$db = @mysqli_connect($host, $user, $password, $name);
	if($db){
		mysqli_set_charset($db, 'utf8mb4');
		// Единый режим независимо от настроек сервера; старые GROUP BY остаются допустимыми.
		if(!mysqli_query($db, "SET SESSION sql_mode='STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO'")){
			mysqli_close($db);
			throw new RuntimeException('Не удалось настроить режим базы данных');
		}
	}
	return $db;
}

function db_query($sql, array $params = []){
	global $db;
	$started = hrtime(true);
	try {
		return $params ? mysqli_execute_query($db, $sql, $params) : mysqli_query($db, $sql);
	} finally {
		if (function_exists('db_query_stats_record')) db_query_stats_record((hrtime(true) - $started) / 1e9);
	}
}

function db_fetch_array($r, $mode = MYSQLI_BOTH){
	return ($r instanceof mysqli_result) ? (mysqli_fetch_array($r, $mode) ?: false) : false;
}

function db_fetch_assoc($r){
	return ($r instanceof mysqli_result) ? (mysqli_fetch_assoc($r) ?: false) : false;
}

function db_num_rows($r){
	return ($r instanceof mysqli_result) ? mysqli_num_rows($r) : false;
}

// аналог db_result(): $field — смещение или имя колонки
function db_result($r, $row = 0, $field = 0){
	if(!($r instanceof mysqli_result)){return false;}
	if($row < 0 || $row >= mysqli_num_rows($r)){return false;}
	mysqli_data_seek($r, $row);
	$data = mysqli_fetch_array($r, MYSQLI_BOTH);
	if(!$data || !array_key_exists($field, $data)){return false;}
	return $data[$field];
}

function db_insert_id(){
	global $db;
	return mysqli_insert_id($db);
}

function db_affected_rows(){
	global $db;
	return mysqli_affected_rows($db);
}

function db_error(){
	global $db;
	return mysqli_error($db);
}

function db_escape($str){
	global $db;
	return mysqli_real_escape_string($db, (string)$str);
}


// ---- Хелперы с плейсхолдерами (SEC-06.01, CONVENTIONS §2) ----
// Значения передаются только параметрами `?`; mysqli_execute_query отдаёт их
// серверу строками, а MySQL приводит типы сам, как и в запросах с кавычками.
// Запросы идут через db_querll(), если он загружен (счётчик и время в памяти запроса).

// Новый слой не маскирует ошибку SQL как отсутствие строки; legacy db_query сохраняет false.
function db_run(string $sql, array $params = []){
	$result = function_exists('db_querll') ? db_querll($sql, $params) : db_query($sql, $params);
	if($result === false) throw new RuntimeException('Не удалось выполнить запрос к базе данных');
	return $result;
}

// одна строка (assoc) или null
function db_row(string $sql, array $params = []): ?array{
	$r = db_run($sql, $params);
	if(!($r instanceof mysqli_result)){return null;}
	$row = mysqli_fetch_assoc($r);
	mysqli_free_result($r);
	return $row ?: null;
}

// все строки (assoc)
function db_all(string $sql, array $params = []): array{
	$r = db_run($sql, $params);
	if(!($r instanceof mysqli_result)){return [];}
	$rows = mysqli_fetch_all($r, MYSQLI_ASSOC);
	mysqli_free_result($r);
	return $rows;
}

// первое поле первой строки или null
function db_val(string $sql, array $params = []){
	$r = db_run($sql, $params);
	if(!($r instanceof mysqli_result)){return null;}
	$row = mysqli_fetch_row($r);
	mysqli_free_result($r);
	return $row ? $row[0] : null;
}

// INSERT/UPDATE/DELETE: число затронутых строк, ошибка SQL — исключение.
// В транзакции недопустимы предупреждения о потере данных: они должны откатить и прежние списания.
// При autocommit SQL-предупреждение уже применено сервером; атомарные операции должны использовать db_tx.
function db_exec(string $sql, array $params = []): int{
	global $db;
	db_run($sql, $params);
	$affected = (int)mysqli_affected_rows($db);
	$state =& db_tx_state();
	if($state['depth'] > 0 && mysqli_warning_count($db) > 0){
		$warnings = mysqli_get_warnings($db);
		if($warnings === false) throw new RuntimeException('Не удалось проверить результат запроса к базе данных');
		do {
			if(in_array($warnings->errno, [1261, 1262, 1263, 1264, 1265, 1292, 1299, 1366, 1406, 1411, 1690, 3819], true)){
				throw new RuntimeException('Запрос к базе данных привёл к потере данных');
			}
		} while($warnings->next());
	}
	return $affected;
}

// ---- Транзакции (DB-02, CONVENTIONS §3) ----
// db_tx(function () { ... }): begin → fn → commit. Откат (rollback) при исключении (оно пробрасывается)
// и при возврате false из fn (db_tx вернёт false). Результат fn при успехе возвращается как есть.
// Вложенный вызов выполняется в рамках внешней транзакции: откатывает всё только внешний db_tx.
// Таблицы должны быть InnoDB (миграция 0004), иначе rollback ничего не вернёт.
// Обработчики относятся к внешней транзакции, вложенные db_tx не создают savepoint.
function &db_tx_state(): array {
    static $state = ['depth' => 0, 'commit' => [], 'rollback' => []];
    return $state;
}
function db_tx_on_commit(callable $callback): bool {
    $state =& db_tx_state();
    if ($state['depth'] === 0) return false;
    $state['commit'][] = $callback;
    return true;
}
function db_tx_on_rollback(callable $callback): bool {
    $state =& db_tx_state();
    if ($state['depth'] === 0) return false;
    $state['rollback'][] = $callback;
    return true;
}
function db_tx_run_callbacks(array $callbacks): ?Throwable {
    $error = null;
    foreach ($callbacks as $callback) {
        try { $callback(); } catch (Throwable $e) { $error ??= $e; }
    }
    return $error;
}
// Завершать внутреннее состояние и callbacks нужно даже при ошибке соединения.
function db_tx_abort(?Throwable $original = null): ?Throwable {
    global $db;
    $state =& db_tx_state();
    $rollbackError = null;
    try {
        if (!mysqli_rollback($db)) $rollbackError = new RuntimeException('Не удалось откатить транзакцию');
    } catch (Throwable $e) {
        $rollbackError = $e;
    } finally {
        $callbacks = array_reverse($state['rollback']);
        $state = ['depth' => 0, 'commit' => [], 'rollback' => []];
        $callbackError = db_tx_run_callbacks($callbacks);
    }
    return $original ?? $rollbackError ?? $callbackError;
}
function db_tx(callable $fn){
    global $db;
    $state =& db_tx_state();
    if ($state['depth'] > 0) {
        $state['depth']++;
        try { return $fn(); } finally { $state['depth']--; }
    }
    if (!mysqli_begin_transaction($db)) throw new RuntimeException('Не удалось начать транзакцию');
    $state = ['depth' => 1, 'commit' => [], 'rollback' => []];
    try {
        $result = $fn();
    } catch (Throwable $e) {
        throw db_tx_abort($e);
    }
    if ($result === false) {
        $error = db_tx_abort();
        if ($error) throw $error;
        return false;
    }
    try {
        if (!mysqli_commit($db)) throw new RuntimeException('Не удалось завершить транзакцию');
    } catch (Throwable $e) {
        throw db_tx_abort($e);
    }
    $callbacks = $state['commit'];
    $state = ['depth' => 0, 'commit' => [], 'rollback' => []];
    $error = db_tx_run_callbacks($callbacks);
    if ($error) throw $error;
    return $result;
}
