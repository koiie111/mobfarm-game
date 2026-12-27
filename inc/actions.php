<?php
// Флаг зарезервирован для будущей реализации этой функции.
if (!app_config_get('FEATURE_ACTIONS')) {
    route_unavailable();
    return;
}
route_unavailable();
