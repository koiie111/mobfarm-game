<?php
declare(strict_types=1);

/** Равновероятный ключ без преобразования его типа.
 * @param array<array-key, mixed> $items
 */
function random_array_key(array $items): int|string
{
    $keys=array_keys($items);
    if ($keys === []) throw new ValueError('array_rand(): Argument #1 ($array) cannot be empty');
    return $keys[random_int(0,count($keys)-1)];
}
