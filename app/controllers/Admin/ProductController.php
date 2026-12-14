<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Models\Product;

/** Admin\ProductController - product moderation (activate / deactivate). */
final class ProductController extends AdminController
{
    public function index(): void
    {
        Auth::requireAdmin();
        $products = new Product();

        if ($this->isPost()) {
            $this->guardPost();
            $pid = (int) ($_POST['product_id'] ?? 0);
            $to  = ($_POST['to'] ?? '') === 'active' ? 'active' : 'inactive';
            $changed = $products->setStatus($pid, $to);
            $this->flash($changed ? 'success' : 'error', $changed ? 'Product #' . $pid . ' is now ' . $to . '.' : 'No change was made.');
            $this->redirect('admin/products.php');
        }

        $this->render('admin/products', ['products' => $products->listAll()], 'Manage products');
    }
}
