<?php

session_start();
//выделяем уникальный идентификатор сессии (в файле храним только его хэш)
$id = session_id();

//файл, в котором храним идентификаторы и время
$base = dirname(__DIR__)."/session.txt";
$count = 0;

if ($id!="")
{
 $hid = sha1($id);
 $CurrentTime = time();
 //через какое время сессии удаляются
 $LastTime = $CurrentTime - 36;

 $fp = fopen($base, "c+");
 if ($fp && flock($fp, LOCK_EX))
 {
  $ResFile = array();
  $is_sid_in_file = 0;
  while (($row = fgets($fp)) !== false) {
   $line = explode("|", trim($row));
   if (count($line) < 2 || $line[1] <= $LastTime) { continue; }
   if ($line[0] == $hid) { $line[1] = $CurrentTime; $is_sid_in_file = 1; }
   $ResFile[] = $line[0]."|".$line[1];
  }
  if (!$is_sid_in_file) { $ResFile[] = $hid."|".$CurrentTime; }

  ftruncate($fp, 0);
  rewind($fp);
  fwrite($fp, implode("\n", $ResFile)."\n");
  fflush($fp);
  flock($fp, LOCK_UN);
  $count = sizeof($ResFile);
 }
 if ($fp) { fclose($fp); }
}

echo $count;
?>
