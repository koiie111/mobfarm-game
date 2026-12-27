<?php
// Флаг зарезервирован для будущей интеграции; поставщик оплаты ещё не реализован.
if (!app_config_get('FEATURE_PAYMENT')) {
    route_unavailable();
    return;
}
route_unavailable();
