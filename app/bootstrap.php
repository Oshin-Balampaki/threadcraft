<?php
declare(strict_types=1);

/** bootstrap.php - every front controller (page file) starts by requiring this. */

date_default_timezone_set('Asia/Kathmandu');

require __DIR__ . '/autoload.php';
require __DIR__ . '/helpers.php';

App\Core\Session::start();
