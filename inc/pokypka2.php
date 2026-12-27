<?php
// Флаг зарезервирован для будущей реализации этой функции.
if (!app_config_get('FEATURE_PAYMENT')) {
    route_unavailable();
    return;
}
route_unavailable();
