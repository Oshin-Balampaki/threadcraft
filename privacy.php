<?php
// Front controller: hands the request to HomeController::privacy().
require __DIR__ . '/app/bootstrap.php';

(new App\Controllers\HomeController())->privacy();
