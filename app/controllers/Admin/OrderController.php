<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Models\Order;
use App\Models\OrderStatus;

/** Admin\OrderController - read-only overview of all orders with a status filter. */
final class OrderController extends AdminController
{
    public function index(): void
    {
        Auth::requireAdmin();
        $statuses = OrderStatus::ALL;
        $filter   = in_array($_GET['status'] ?? '', $statuses, true) ? $_GET['status'] : '';

        $this->render('admin/orders', [
            'statuses' => $statuses, 'filter' => $filter, 'orders' => (new Order())->listAll($filter),
        ], 'All orders');
    }
}
