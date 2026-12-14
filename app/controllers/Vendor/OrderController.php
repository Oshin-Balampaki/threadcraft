<?php
declare(strict_types=1);

namespace App\Controllers\Vendor;

use App\Core\Auth;
use App\Models\Order;
use App\Models\OrderStatus;
use PDOException;

/** Vendor\OrderController - accept / discard orders and move them through the status flow. */
final class OrderController extends VendorController
{
    public function index(): void
    {
        $vid    = Auth::requireVendor();
        $orders = new Order();

        if ($this->isPost()) {
            $this->guardPost();
            $orderId   = (int) ($_POST['order_id'] ?? 0);
            $newStatus = (string) ($_POST['to'] ?? '');

            try {
                $label = $orders->changeStatus($orderId, $vid, $newStatus);
                $label === null
                    ? $this->flash('error', 'That change is not allowed for this order.')
                    : $this->flash('success', 'Order #' . $orderId . ' is now: ' . $label . '.');
            } catch (PDOException $e) {
                error_log('Order update failed: ' . $e->getMessage());
                $this->flash('error', 'Sorry, the order could not be updated.');
            }
            $this->redirect('vendor/orders.php' . (isset($_GET['status']) ? '?status=' . urlencode((string) $_GET['status']) : ''));
        }

        $statuses = OrderStatus::ALL;
        $filter   = in_array($_GET['status'] ?? '', $statuses, true) ? $_GET['status'] : '';
        $list     = $orders->listForVendor($vid, $filter);

        $this->render('vendor/orders', [
            'statuses' => $statuses, 'filter' => $filter,
            'orders' => $list, 'items' => $orders->itemsForOrders($list),
        ], 'Orders');
    }
}
