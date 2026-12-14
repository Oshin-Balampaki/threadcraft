<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Cart;

/** CartController - view the cart and add / remove / update lines. */
final class CartController extends Controller
{
    public function index(): void
    {
        $cart = new Cart();

        if ($this->isPost()) {
            $this->guardPost();
            $action = $_POST['action'] ?? (isset($_POST['remove']) ? 'remove' : 'update');

            if ($action === 'add') {
                $title = $cart->add((int) ($_POST['product_id'] ?? 0), (int) ($_POST['qty'] ?? 1));
                $title === null
                    ? $this->flash('error', 'Sorry, that product is not available.')
                    : $this->flash('success', '"' . $title . '" was added to your cart.');
            } elseif ($action === 'remove') {
                $cart->remove((int) $_POST['remove']);
                $this->flash('info', 'Item removed from your cart.');
            } else {
                $cart->update((array) ($_POST['qty'] ?? []));
                $this->flash('success', 'Cart updated.');
            }
            $this->redirect('cart.php');
        }

        $lines = $cart->lines();
        $this->render('cart/index', ['lines' => $lines, 'total' => array_sum(array_column($lines, 'line_total'))], 'Your cart');
    }
}
