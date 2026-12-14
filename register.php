<?php
// Front controller: hands the request to AuthController::register().
require __DIR__ . '/app/bootstrap.php';

(new App\Controllers\AuthController())->register();
