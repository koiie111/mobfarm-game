<?php
$time ??= time();
require_once __DIR__ . '/tick/animal_income.php';
tick_tree_income((int)$ku['id'], (int)$time);
