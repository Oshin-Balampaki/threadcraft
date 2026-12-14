<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Session;
use App\Models\Cart;
use App\Models\Order;
use PDOException;
use RuntimeException;

/** CheckoutController - checkout (login required) and the thank-you page. */
final class CheckoutController extends Controller
{
    public function checkout(): void
    {
        $uid  = Auth::requireCustomer();
        $cart = new Cart();
        $lines = $cart->lines();

        if (!$lines) {
            $this->flash('info', 'Your cart is empty.');
            $this->redirect('products.php');
        }

        $errors  = [];
        $method  = 'delivery';
        $address = '';

        if ($this->isPost()) {
            $this->guardPost();
            $method  = in_array($_POST['delivery_method'] ?? '', ['delivery', 'collection'], true) ? $_POST['delivery_method'] : 'delivery';
            $address = $this->post('delivery_address', 255);

            if ($method === 'delivery' && mb_strlen($address) < 10) {
                $errors[] = 'Please enter a full delivery address (at least 10 characters).';
            }

            if (!$errors) {
                try {
                    $orderIds = (new Order())->place($uid, $lines, $method, $address);
                    $cart->clear();
                    Session::set('last_orders', $orderIds);
                    $this->flash('success', 'Order placed successfully! The vendor will confirm it shortly.');
                    $this->redirect('thankyou.php');
                } catch (RuntimeException $e) {
                    $errors[] = $e->getMessage();
                    $lines = $cart->lines();
                } catch (PDOException $e) {
                    error_log('Checkout failed: ' . $e->getMessage());
                    $errors[] = 'Sorry, we could not place your order. Please try again.';
                }
            }
        }

        $this->render('cart/checkout', [
            'lines' => $lines, 'total' => Cart::total($lines),
            'errors' => $errors, 'method' => $method, 'address' => $address,
        ], 'Checkout');
    }

    public function thankYou(): void
    {
        $uid = Auth::requireCustomer();
        $ids = array_map('intval', Session::get('last_orders', []));
        $this->render('cart/thankyou', ['orders' => (new Order())->byIdsForCustomer($ids, $uid)], 'Thank you');
    }
}
