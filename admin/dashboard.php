<?php
// Front controller: hands the request to Admin\DashboardController::index().
require __DIR__ . '/../app/bootstrap.php';

(new App\Controllers\Admin\DashboardController())->index();
