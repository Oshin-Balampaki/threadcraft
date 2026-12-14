<?php
// Front controller: hands the request to CartController::index().
require __DIR__ . '/app/bootstrap.php';

(new App\Controllers\CartController())->index();
