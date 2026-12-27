<?php
require_once __DIR__.'/lib/layout.php';
// Старые обработчики полагаются на завершение запроса при первом выводе подвала.
if (layout_end()) exit;
