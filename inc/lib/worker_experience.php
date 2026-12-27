<?php
declare(strict_types=1);
require_once __DIR__ . '/experience.php';

/** @param array<string,mixed> $effects */
function worker_experience(int|float|string $base, array $effects, string $equipment, bool $hydro): string
{
    $bee=isset($effects['shmel_act']) ? 2 : 1;
    return experience_compose_exact($base, [
        $hydro && isset($effects['hp_act']) ? experience_multiply($effects['hp_ps'] ?? 0,$bee) : 0,
        $hydro && isset($effects['mc_hp_act']) ? ($effects['mc_hp_ps'] ?? 0) : 0,
        isset($effects['sc_act']) ? 100 : 0,
        isset($effects['vtr_act']) || isset($effects['vetruk']) ? 300 : 0,
        isset($effects['drakon_act']) ? 300 : 0,
        experience_multiply($effects[$equipment] ?? 0,$bee),
        isset($effects['school_act']) ? 100 : 0,
        isset($effects['lib_act']) ? 50 : 0,
    ], isset($effects['dexp']));
}
