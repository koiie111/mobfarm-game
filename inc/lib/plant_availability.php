<?php
declare(strict_types=1);

// Только новые посадки на грядках. Урожай, склад и рецепты сохраняют свои номера.
const FARM_RETIRED_PLANTS = [286, 287, 288, 289, 290, 291, 293, 294, 295, 303, 306, 307, 311, 312, 316];

function farm_can_plant(int $id): bool
{
    return $id > 0 && !in_array($id, FARM_RETIRED_PLANTS, true);
}

/** Условие для выборки семян из kolhoz_plant, без данных запроса. */
function farm_available_sql(): string
{
    return '`id` NOT IN ('.implode(',', FARM_RETIRED_PLANTS).')';
}
