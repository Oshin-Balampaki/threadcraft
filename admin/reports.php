<?php
// Front controller: hands the request to Admin\ReportController::index().
require __DIR__ . '/../app/bootstrap.php';

(new App\Controllers\Admin\ReportController())->index();
