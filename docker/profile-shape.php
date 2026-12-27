<?php
declare(strict_types=1);

/** Только SQL-ключевые слова и имена из схемы; значения и неизвестные токены заменяются на ?. */
function profileShape(string $sql, array $names): string {
    $keywords=array_fill_keys(explode(' ', 'SELECT INSERT UPDATE DELETE REPLACE FROM INTO WHERE AND OR NOT NULL IS AS ON JOIN LEFT RIGHT INNER OUTER GROUP BY ORDER LIMIT ASC DESC SET VALUES DISTINCT COUNT SUM MIN MAX COALESCE IF CASE WHEN THEN ELSE END IN LIKE UNION ALL FOR SHARE OFFSET TRUE FALSE BEGIN START TRANSACTION COMMIT ROLLBACK CAST DECIMAL CHAR SIGNED UNSIGNED GREATEST LEAST TRIM TRAILING LEADING UNIX_TIMESTAMP'), true);
    $out=[]; $n=strlen($sql);
    for ($i=0; $i<$n;) {
        $c=$sql[$i];
        if (ctype_space($c)) { $i++; continue; }
        if ($c==='#' || ($c==='-' && ($sql[$i+1] ?? '')==='-')) { while ($i<$n && $sql[$i]!=="\n") $i++; continue; }
        if ($c==='/' && ($sql[$i+1] ?? '')==='*') { $end=strpos($sql,'*/',$i+2); $i=$end===false ? $n : $end+2; continue; }
        if ($c==="'" || $c==='"') {
            $quote=$c; $i++;
            while ($i<$n) { if ($sql[$i]==='\\') { $i+=2; continue; } if ($sql[$i++]===$quote) { if (($sql[$i] ?? '')===$quote) { $i++; continue; } break; } }
            $out[]='?'; continue;
        }
        if ($c==='`') { $end=strpos($sql,'`',$i+1); if ($end===false) { $out[]='?'; break; } $word=substr($sql,$i+1,$end-$i-1); $out[]=isset($names[strtolower($word)]) ? '`'.strtolower($word).'`' : '?'; $i=$end+1; continue; }
        if (ctype_alpha($c) || $c==='_') { $start=$i++; while ($i<$n && (ctype_alnum($sql[$i]) || $sql[$i]==='_')) $i++; $word=substr($sql,$start,$i-$start); $upper=strtoupper($word); $out[]=isset($keywords[$upper]) ? $upper : (isset($names[strtolower($word)]) ? '`'.strtolower($word).'`' : '?'); continue; }
        if (ctype_digit($c)) { while ($i<$n && (ctype_digit($sql[$i]) || $sql[$i]==='.')) $i++; $out[]='?'; continue; }
        if (str_contains('(),.=*<>!?+-', $c)) $out[]=$c; else $out[]='?';
        $i++;
    }
    return implode(' ', $out);
}
