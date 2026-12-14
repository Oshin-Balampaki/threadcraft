<?php
// Front controller: hands the request to Vendor\OrderController::index().
require __DIR__ . '/../app/bootstrap.php';

(new App\Controllers\Vendor\OrderController())->index();
