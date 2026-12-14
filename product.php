<?php
// Front controller: hands the request to ShopController::show().
require __DIR__ . '/app/bootstrap.php';

(new App\Controllers\ShopController())->show();
