<?php
// Front controller: hands the request to CheckoutController::thankYou().
require __DIR__ . '/app/bootstrap.php';

(new App\Controllers\CheckoutController())->thankYou();
