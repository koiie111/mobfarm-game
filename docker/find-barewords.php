<?php
// Ищет «голые» константы вида $a[key] и key => вне строк (в PHP 8 это Error). Запуск: php docker/find-barewords.php [--fix]
$fix = in_array('--fix', $argv);
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator('.', FilesystemIterator::SKIP_DOTS));
$known = ['true','false','null','PHP_EOL','E_ALL','E_NOTICE','M_PI','SORT_STRING','SORT_NUMERIC','COUNT_RECURSIVE'];
foreach ($it as $file) {
    $path = $file->getPathname();
    if (substr($path, -4) !== '.php' || strpos($path, './.git/') === 0) continue;
    $src = file_get_contents($path);
    $t = @token_get_all($src);
    $out = ''; $inStr = false; $hits = 0; $n = count($t);
    for ($i = 0; $i < $n; $i++) {
        $tok = $t[$i];
        $text = is_array($tok) ? $tok[1] : $tok;
        if ($tok === '"' || $tok === '`') $inStr = !$inStr;
        if (is_array($tok) && $tok[0] === T_START_HEREDOC) $inStr = true;
        if (is_array($tok) && $tok[0] === T_END_HEREDOC) $inStr = false;
        if (!$inStr && is_array($tok) && $tok[0] === T_STRING && !in_array(strtolower($text), array_map('strtolower', $known)) && !defined($text)) {
            // предыдущий/следующий значимые токены
            $p = $i - 1; while ($p >= 0 && is_array($t[$p]) && in_array($t[$p][0], [T_WHITESPACE])) $p--;
            $q = $i + 1; while ($q < $n && is_array($t[$q]) && in_array($t[$q][0], [T_WHITESPACE])) $q++;
            $prev = $t[$p] ?? null; $next = $t[$q] ?? null;
            $isKey = ($prev === '[' && $next === ']');
            $isArrKey = ($next !== null && is_array($next) && $next[0] === T_DOUBLE_ARROW && ($prev === '(' || $prev === ',' || $prev === '[' ));
            if ($isKey || $isArrKey) {
                $hits++;
                fprintf(STDERR, "%s:%d: %s\n", $path, $tok[2], $text);
                if ($fix) $text = "'" . $text . "'";
            }
        }
        $out .= $text;
    }
    if ($fix && $hits) file_put_contents($path, $out);
}
