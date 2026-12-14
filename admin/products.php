<?php
// Front controller: hands the request to Admin\ProductController::index().
require __DIR__ . '/../app/bootstrap.php';

(new App\Controllers\Admin\ProductController())->index();
