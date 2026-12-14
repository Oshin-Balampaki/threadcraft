<?php
// Front controller: hands the request to ShopController::index().
require __DIR__ . '/app/bootstrap.php';

(new App\Controllers\ShopController())->index();
