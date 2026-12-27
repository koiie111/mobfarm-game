<?php
require_once dirname(__DIR__).'/inc/start_sess.php';
echo "".db_result(db_query("SELECT COUNT(*) FROM `kolhoz_user` WHERE `date_last` > '".(time()-600)."'"), 0)."";
?>