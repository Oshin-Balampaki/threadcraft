<?php
declare(strict_types=1);

namespace App\Controllers\Vendor;

use App\Core\Auth;
use App\Models\Category;
use App\Models\Product;

/** Vendor\ProductController - product management: list, add, edit and delete. */
final class ProductController extends VendorController
{
    public function index(): void
    {
        $vid = Auth::requireVendor();
        $products = new Product();

        if ($this->isPost()) {
            $this->guardPost();
            $result = $products->deleteOwned((int) ($_POST['product_id'] ?? 0), $vid);

            if ($result === null) {
                $this->flash('error', 'Product not found.');
            } elseif ($result['hard']) {
                $this->flash('success', '"' . $result['title'] . '" was deleted.');
            } else {
                $this->flash('success', '"' . $result['title'] . '" was removed from the store (kept in order history).');
            }
            $this->redirect('vendor/products.php');
        }

        $this->render('vendor/products', ['products' => $products->listForVendor($vid)], 'My products');
    }

    /** Add (no id) or edit (id) a product; edits only succeed for the vendor's own products. */
    public function form(): void
    {
        $vid = Auth::requireVendor();
        $id  = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
        $products = new Product();

        $product = ['title' => '', 'description' => '', 'price' => '', 'stock' => '', 'category_id' => '', 'image_url' => '', 'status' => 'active'];

        if ($id > 0) {
            $found = $products->findOwned($id, $vid);
            if (!$found) {
                $this->flash('error', 'Product not found.');
                $this->redirect('vendor/products.php');
            }
            $product = $found;
        }

        $categories = (new Category())->all();
        $errors = [];

        if ($this->isPost()) {
            $this->guardPost();
            $product['title']       = $this->post('title', 120);
            $product['description'] = $this->post('description', 2000);
            $product['price']       = $this->post('price', 12);
            $product['stock']       = $this->post('stock', 6);
            $product['category_id'] = (int) ($_POST['category_id'] ?? 0);
            $product['image_url']   = $this->post('image_url', 255);
            $product['status']      = ($_POST['status'] ?? '') === 'inactive' ? 'inactive' : 'active';

            $validCategory = in_array($product['category_id'], array_map('intval', array_column($categories, 'category_id')), true);
            $image = $product['image_url'] !== '' ? $product['image_url'] : 'assets/img/placeholder.svg';

            if (mb_strlen($product['title']) < 3)                                   $errors[] = 'Title must be at least 3 characters.';
            if (mb_strlen($product['description']) < 10)                            $errors[] = 'Please write a description of at least 10 characters.';
            if (!is_numeric($product['price']) || (float) $product['price'] <= 0)   $errors[] = 'Price must be a number greater than 0.';
            if (!ctype_digit($product['stock']))                                    $errors[] = 'Stock must be a whole number (0 or more).';
            if (!$validCategory)                                                    $errors[] = 'Please choose a category.';
            if (!preg_match('#^(https?://|assets/img/)#i', $image))                 $errors[] = 'Image must be a web link (https://...) or leave it blank.';

            if (!$errors) {
                if ($id > 0) {
                    $products->update($id, $vid, $product, $image);
                    $this->flash('success', '"' . $product['title'] . '" was updated.');
                } else {
                    $products->insert($vid, $product, $image);
                    $this->flash('success', '"' . $product['title'] . '" was added to your store.');
                }
                $this->redirect('vendor/products.php');
            }
        }

        $this->render('vendor/product_form', [
            'id' => $id, 'product' => $product, 'categories' => $categories, 'errors' => $errors,
        ], $id > 0 ? 'Edit product' : 'Add product');
    }
}
