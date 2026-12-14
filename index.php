<?php
// Front controller: hands the request to HomeController::index().
require __DIR__ . '/app/bootstrap.php';

(new App\Controllers\HomeController())->index();
