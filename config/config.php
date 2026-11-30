<?php

define('APP_TIMEZONE', getenv('ICG_APP_TIMEZONE') ?: 'America/Lima');
define('DB_HOST', getenv('ICG_DB_HOST') ?: 'localhost');
define('DB_NAME', getenv('ICG_DB_NAME') ?: 'icg_tareas');
define('DB_USER', getenv('ICG_DB_USER') ?: 'root');
define('DB_PASS', getenv('ICG_DB_PASS') !== false ? getenv('ICG_DB_PASS') : '');

date_default_timezone_set(APP_TIMEZONE);

?>