<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Session;
use App\Models\Category;
use App\Models\Model;
use App\Models\Product;
use App\Models\Review;
use PDOException;

/** ShopController - product listing, search and product detail with reviews. */
final class ShopController extends Controller
{
    public function index(): void
    {
        $q    = trim((string) ($_GET['q'] ?? ''));
        $cat  = (int) ($_GET['category'] ?? 0);
        $sort = (string) ($_GET['sort'] ?? 'newest');

        $this->render('shop/index', [
            'q'          => $q,
            'cat'        => $cat,
            'sort'       => $sort,
            'products'   => (new Product())->search($q, $cat, $sort),
            'categories' => (new Category())->all(),
        ], 'Shop');
    }

    public function show(): void
    {
        $id      = (int) ($_GET['id'] ?? $_POST['product_id'] ?? 0);
        $model   = new Product();
        $product = $model->findActive($id);

        if (!$product) {
            $this->render('shop/not_found', [], 'Product not found', 404);
            return;
        }

        if ($this->isPost()) {
            $this->guardPost();
            $this->handleReviewAction($id);
            $this->redirect('product.php?id=' . $id);
        }

        // Count a view once per visitor session (UPDATE).
        $viewed = Session::get('viewed', []);
        if (empty($viewed[$id])) {
            $model->incrementViews($id);
            $viewed[$id] = true;
            Session::set('viewed', $viewed);
            $product['views']++;
        }

        $this->render('shop/show', [
            'id'      => $id,
            'product' => $product,
            'reviews' => (new Review())->forProduct($id),
            'related' => $model->related((int) $product['category_id'], $id),
        ], $product['title']);
    }

    /** Review actions (INSERT / DELETE) - logged-in customers only. */
    private function handleReviewAction(int $productId): void
    {
        $uid    = Auth::requireCustomer();
        $action = $_POST['action'] ?? '';
        $reviews = new Review();

        if ($action === 'review') {
            $rating  = (int) ($_POST['rating'] ?? 0);
            $comment = $this->post('comment', 500);

            if ($rating < 1 || $rating > 5 || mb_strlen($comment) < 5) {
                $this->flash('error', 'Please choose a rating (1-5) and write at least 5 characters.');
                return;
            }
            try {
                $reviews->add($productId, $uid, $rating, $comment);
                $this->flash('success', 'Thanks! Your review has been posted.');
            } catch (PDOException $e) {
                $this->flash('error', Model::isDuplicate($e)
                    ? 'You have already reviewed this product. Delete your review to write a new one.'
                    : 'Sorry, your review could not be saved.');
            }
        } elseif ($action === 'delete_review') {
            $reviews->deleteOwn((int) ($_POST['review_id'] ?? 0), $uid);
            $this->flash('success', 'Your review was deleted.');
        }
    }
}
