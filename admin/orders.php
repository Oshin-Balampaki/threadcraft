<?php
// Front controller: hands the request to Admin\OrderController::index().
require __DIR__ . '/../app/bootstrap.php';

(new App\Controllers\Admin\OrderController())->index();
