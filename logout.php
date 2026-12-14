<?php
// Front controller: hands the request to AuthController::logout().
require __DIR__ . '/app/bootstrap.php';

(new App\Controllers\AuthController())->logout();
