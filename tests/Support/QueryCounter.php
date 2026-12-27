<?php
// Подсчёт SQL-запросов страницы (F-07): общий код для `make queries` и QueryBudgetTest.
// Запросы берутся из general_log (log_output=TABLE), поэтому нужны права root в тестовой БД.

final class QueryCounter
{
    private mysqli $root;

    public function __construct()
    {
        mysqli_report(MYSQLI_REPORT_OFF);
        $password = getenv('DB_ROOT_PASSWORD');
        if ($password === false || $password === '') {
            $password = TEST_DB_USER === 'root' ? TEST_DB_PASSWORD : 'root';
        }
        $this->root = new mysqli(TEST_DB_HOST, 'root', $password);
        if ($this->root->connect_errno) {
            throw new RuntimeException('Нет root-доступа к БД для general_log: ' . $this->root->connect_error);
        }
    }

    /**
     * Запросы одного GET после входа. Вход и прогрев в счёт не идут.
     * @param callable():void $request выполняет запрос страницы
     * @return list<string> тексты SQL (Query/Execute) от пользователя веб-приложения
     */
    public function capture(callable $request): array
    {
        $this->root->query("SET GLOBAL log_output='TABLE'");
        $this->root->query('SET GLOBAL general_log=0');
        $this->root->query('TRUNCATE TABLE mysql.general_log');
        $this->root->query('SET GLOBAL general_log=1');
        try {
            $request();
        } finally {
            $this->root->query('SET GLOBAL general_log=0');
        }
        $res = $this->root->execute_query(
            "SELECT CONVERT(argument USING utf8mb4) FROM mysql.general_log
             WHERE command_type IN ('Query','Execute') AND SUBSTRING_INDEX(user_host, '[', 1) = ? AND thread_id <> CONNECTION_ID()
             ORDER BY event_time, thread_id", [TEST_DB_USER]
        );
        $out = [];
        while ($row = $res->fetch_row()) {
            $out[] = (string)$row[0];
        }
        return $out;
    }

    /** Шаблон запроса: строки и числа заменены, списки IN свёрнуты, пробелы схлопнуты. */
    public static function template(string $sql): string
    {
        $sql = preg_replace("/'(?:[^'\\\\]|\\\\.)*'/s", 'S', $sql);
        $sql = preg_replace('/"(?:[^"\\\\]|\\\\.)*"/s', 'S', $sql);
        $sql = preg_replace('/\b\d+(?:\.\d+)?\b/', 'N', $sql);
        $sql = preg_replace('/IN\s*\((?:\s*[NS]\s*,?)+\)/i', 'IN (...)', $sql);
        return trim(preg_replace('/\s+/', ' ', $sql));
    }

    /** @return array<string,int> шаблон => число, по убыванию */
    public static function top(array $queries): array
    {
        $cnt = [];
        foreach ($queries as $q) {
            $t = self::template($q);
            $cnt[$t] = ($cnt[$t] ?? 0) + 1;
        }
        arsort($cnt);
        return $cnt;
    }
}
