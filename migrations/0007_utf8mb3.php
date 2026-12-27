<?php
// DB-03.02: utf8mb3 → utf8mb4; остальное — отдельные задачи.
return function (mysqli $db): void {
    $migrate = require __DIR__ . '/support/charset.php';
    $migrate($db, ['utf8mb3']);
};
