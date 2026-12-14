<?php
// Front controller: hands the request to Admin\AuthController::logout().
require __DIR__ . '/../app/bootstrap.php';

(new App\Controllers\Admin\AuthController())->logout();
