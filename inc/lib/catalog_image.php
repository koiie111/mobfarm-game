<?php

declare(strict_types=1);

/** Только публичные изображения справочников; загрузки игроков здесь не используются. */
function catalog_image(string $catalog, mixed $id): string
{
    $patterns = [
        'fish' => 'images/fish/%s.png',
        'plants' => 'images/plants/%s.png',
        'recipes' => 'images/recipes/%s.png',
        'works' => 'images/works/%s.png',
    ];
    if (!isset($patterns[$catalog]) || (!is_int($id) && !is_string($id)) || !preg_match('/^[1-9][0-9]*$/D', (string) $id)) {
        return 'images/noimage.svg';
    }
    $path = sprintf($patterns[$catalog], $id);
    return is_file(dirname(__DIR__, 2) . '/' . $path) ? $path : 'images/noimage.svg';
}

function catalog_smile_image(mixed $filename): string
{
    if (!is_string($filename) || !preg_match('/^[a-zA-Z0-9_-]+\.(?:png|gif|jpe?g|webp)$/iD', $filename)) {
        return 'images/noimage.svg';
    }
    $path = 'images/smiles/' . $filename;
    return is_file(dirname(__DIR__, 2) . '/' . $path) ? $path : 'images/noimage.svg';
}
