<h1>All products</h1>
<div class="table-wrap"><table>
    <caption class="sr-only">Every product on the platform</caption>
    <thead><tr><th scope="col">Product</th><th scope="col">Vendor</th><th scope="col">Category</th><th scope="col">Price</th><th scope="col">Stock</th><th scope="col">Status</th><th scope="col">Action</th></tr></thead>
    <tbody>
    <?php foreach ($products as $p): ?>
        <tr>
            <td class="cell-product"><img src="<?= e(image_src($p['image_url'])) ?>" alt="" width="56" height="56"><span><?= e($p['title']) ?></span></td>
            <td><?= e($p['business_name']) ?></td>
            <td><?= e($p['category']) ?></td>
            <td><?= e(money($p['price'])) ?></td>
            <td><?= (int) $p['stock'] ?></td>
            <td><span class="badge badge-<?= $p['status'] === 'active' ? 'delivered' : 'discarded' ?>"><?= e(ucfirst($p['status'])) ?></span></td>
            <td>
                <form method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="product_id" value="<?= (int) $p['product_id'] ?>">
                    <input type="hidden" name="to" value="<?= $p['status'] === 'active' ? 'inactive' : 'active' ?>">
                    <button class="btn btn-small<?= $p['status'] === 'active' ? ' btn-danger' : '' ?>" type="submit"><?= $p['status'] === 'active' ? 'Deactivate' : 'Activate' ?></button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table></div>
