<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Session;
use App\Core\Validator;
use App\Core\ReportRange;
use App\Models\Order;
use App\Models\OrderStatus;
use App\Models\Report;
use App\Models\User;

/** CustomerController - the customer dashboard: summary, orders, tracking, reports and profile. */
final class CustomerController extends Controller
{
    public function dashboard(): void
    {
        $uid = Auth::requireCustomer();
        [$stats, $itemsOrdered] = (new Report())->customerDashboard($uid);

        $this->render('customer/dashboard', [
            'userName'     => (string) Session::get('user_name', 'there'),
            'stats'        => $stats,
            'itemsOrdered' => $itemsOrdered,
            'recent'       => (new Order())->recentForCustomer($uid),
        ], 'My account');
    }

    public function orders(): void
    {
        $uid = Auth::requireCustomer();
        $this->render('customer/orders', ['orders' => (new Order())->listForCustomer($uid)], 'My orders');
    }

    public function order(): void
    {
        $uid = Auth::requireCustomer();
        $id  = (int) ($_GET['id'] ?? 0);
        $orders = new Order();
        $order  = $orders->findForCustomer($id, $uid);

        if (!$order) {
            http_response_code(404);
            $this->flash('error', 'Order not found.');
            $this->redirect('orders.php');
        }

        $steps = OrderStatus::steps($order['delivery_method']);
        $this->render('customer/order', [
            'order'      => $order,
            'items'      => $orders->items($id),
            'steps'      => $steps,
            'currentIdx' => array_search($order['status'], $steps, true),
        ], 'Order #' . $order['order_id']);
    }

    public function reports(): void
    {
        $uid   = Auth::requireCustomer();
        $range = ReportRange::fromQuery($_GET);
        $win   = $range->window();
        $report = new Report();

        $this->render('customer/reports', [
            'range'        => $range->toArray(),
            'totals'       => $report->customerTotals($uid, $win),
            'transactions' => $report->customerTransactions($uid, $win),
        ], 'My reports');
    }

    public function profile(): void
    {
        $uid    = Auth::requireCustomer();
        $users  = new User();
        $errors = [];

        if ($this->isPost()) {
            $this->guardPost();
            $action = $_POST['action'] ?? '';

            if ($action === 'profile') {
                $name  = $this->post('full_name', 120);
                $phone = $this->post('phone', 20);
                if (!Validator::minLength($name, 2) || !Validator::phone($phone)) {
                    $errors[] = 'Please enter a valid name and phone number.';
                } else {
                    $users->updateProfile($uid, $name, $phone);
                    Session::set('user_name', $name);
                    $this->flash('success', 'Your profile has been updated.');
                    $this->redirect('profile.php');
                }
            } elseif ($action === 'password') {
                $new = (string) ($_POST['new'] ?? '');
                if (!$users->passwordMatches($uid, (string) ($_POST['current'] ?? ''))) {
                    $errors[] = 'Your current password is incorrect.';
                } elseif (!Validator::password($new)) {
                    $errors[] = 'New password must be at least 8 characters with a letter and a number.';
                } else {
                    $users->updatePassword($uid, $new);
                    $this->flash('success', 'Your password has been changed.');
                    $this->redirect('profile.php');
                }
            }
        }
        $this->render('customer/profile', ['errors' => $errors, 'user' => $users->profile($uid)], 'Edit profile');
    }
}
