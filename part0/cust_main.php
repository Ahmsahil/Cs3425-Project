<?php
require_once 'common.php';

if (isLoggedIn('employee')) redirect('emp_main.php');
$page = $_GET['p'] ?? 'shop';
if ($page != 'shop') require_login('customer');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_login('customer');
    $cid    = $_SESSION['customer_id'];
    $action = $_POST['action'];
    $pid    = (int)($_POST['product_id'] ?? 0);
    $qty    = (int)($_POST['qty'] ?? 0);
    $goTo   = 'cust_main.php?p=cart';



    if ($action == 'add') {
        $goTo = 'cust_main.php?cat=' . (int)$_POST['cat'];
        $product = getProduct($pid);
        if (!$product || $product['status'] != 'active') flash('That product is not available.', 'error');
        elseif ($qty < 1) flash('Quantity must be at least 1.', 'error');
        else {
            addToCart($cid, $pid, $qty);
            flash("Added $qty x {$product['name']} to your cart.");
        }
    }



    if ($action == 'update') {
        if ($qty < 1) flash('Quantity must be at least 1 (use Remove to delete an item).', 'error');
        else {
            updateCartQty($cid, $pid, $qty);
            flash('The quantity was updated.');
        }
    }
    

    if ($action == 'remove') {
        removeFromCart($cid, $pid);
        flash('The item was removed from your cart.');
    }



    if ($action == 'checkout') {
        $result = checkout($cid);
        if ($result['ok']) {
            flash('Thank you! Your order number is ' . $result['order_id'] . '.');
            $goTo = 'cust_main.php?p=orders';
        } elseif ($result['problems']) {
            $msg = 'No order was created. ';
            foreach ($result['problems'] as $pr) {
                if ($pr['available'] > 0) $msg .= "Not enough stock for {$pr['name']} (only {$pr['available']} left). ";
                else                      $msg .= "{$pr['name']} is no longer available. ";
            }
            flash($msg . 'Please update or remove these items.', 'error');
        } else {
            flash($result['error'], 'error');
        }
    }




    if ($action == 'changepw') {
        $goTo = 'cust_main.php?p=password';
        $new  = $_POST['new'];
        if (strlen($new) < 8)            flash('The new password must be at least 8 characters.', 'error');
        elseif ($new !== $_POST['new2']) flash('The two new passwords do not match.', 'error');
        elseif (!changeCustomerPassword($cid, $_POST['old'], $new)) flash('The current password is wrong.', 'error');
        else {
            flash('Your password was changed.');
            $goTo = 'cust_main.php';
        }
    }




    if ($action == 'logout') {
        session_destroy();
        session_start();
        flash('You have been logged out.');
        $goTo = 'cust_main.php';
    }

    redirect($goTo);
}




$title = 'Husky Store';
include 'header.php';
$cid = isLoggedIn('customer') ? $_SESSION['customer_id'] : 0;
?>

<?php if ($page == 'cart'): ?>
  <h1>Your shopping cart</h1>
  <?php $items = getCart($cid); $total = 0; ?>
  <?php if (!$items): ?>
    <p>Your cart is empty. <a href="cust_main.php">Continue shopping</a>.</p>
  <?php else: ?>
    <table>
      <tr><th>Product</th><th class="num">Price</th><th>Quantity</th><th class="num">Subtotal</th></tr>
      <?php foreach ($items as $item):
          $subtotal = $item['price'] * $item['quantity'];
          $total += $subtotal; ?>


        <tr>
          <td><?= h($item['name']) ?></td>
          <td class="num"><?= money($item['price']) ?></td>
          <td>
            <form class="inline" method="post">
              <input type="hidden" name="product_id" value="<?= $item['product_id'] ?>">
              <input type="number" name="qty" min="1" value="<?= $item['quantity'] ?>">
              <button class="small" name="action" value="update">Update</button>
              <button class="small secondary" name="action" value="remove" formnovalidate>Remove</button>
            </form>
          </td>
          <td class="num"><?= money($subtotal) ?></td>
        </tr>


      <?php endforeach; ?>
      <tr class="total"><td colspan="3">Total</td><td class="num"><?= money($total) ?></td></tr>
    </table>
    <form method="post">
      <button name="action" value="checkout">Check out</button>
      <a class="button secondary" href="cust_main.php">Continue shopping</a>
    </form>
  <?php endif; ?>




<?php elseif ($page == 'orders'): ?>
  <h1>My orders</h1>
  <?php $orders = getOrders($cid); ?>
  <?php if (!$orders) echo '<p>You have no orders yet.</p>'; ?>
  <?php foreach ($orders as $order): ?>
    <details class="order" open>
      <summary>Order #<?= $order['order_id'] ?> · <?= h($order['order_time']) ?> · <?= h($order['status']) ?> · total <?= money($order['total_amount']) ?></summary>
      <table>
        <tr><th>Product ID</th><th>Product</th><th class="num">Price at order</th><th class="num">Quantity</th></tr>
        <?php foreach (getOrderDetails($order['order_id']) as $d): ?>
          <tr>
            <td><?= $d['product_id'] ?></td>
            <td><?= h($d['name']) ?></td>
            <td class="num"><?= money($d['unit_price']) ?></td>
            <td class="num"><?= $d['quantity'] ?></td>
          </tr>
        <?php endforeach; ?>
      </table>
    </details>
  <?php endforeach; ?>



  
<?php elseif ($page == 'password'): ?>
  <h1>Change password</h1>
  <form class="box" method="post">
    <label>Current password <input type="password" name="old" required></label>
    <label>New password (at least 8 characters) <input type="password" name="new" required></label>
    <label>Confirm new password <input type="password" name="new2" required></label>
    <button name="action" value="changepw">Change password</button>
    <a class="button secondary" href="cust_main.php">Cancel</a>
  </form>



<?php elseif ($page == 'logout'): ?>
  <h1>Log out</h1>
  <p>Do you really want to log out?</p>
  <form class="box" method="post">
    <button name="action" value="logout">Log out</button>
    <a class="button secondary" href="cust_main.php">Stay logged in</a>
  </form>



<?php else: ?>
  <?php $cat = (int)($_GET['cat'] ?? 0); ?>
  <h1>Shop by category</h1>
  <form class="inline" method="get">
    <label>Category
      <select name="cat">
        <option value="0">-- choose a category --</option>
        <?php foreach (getCategories() as $c): ?>
          <option value="<?= $c['category_id'] ?>" <?= $c['category_id'] == $cat ? 'selected' : '' ?>><?= h($c['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <button>Show products</button>
  </form>


  
  <?php if (!$cid): ?>
    <p class="hint"><a href="login.php">Log in</a> to add products to your cart.</p>
  <?php endif; ?>

  <?php if ($cat > 0): $products = getProductsByCategory($cat); ?>
    <?php if (!$products): ?>
      <p>No products in this category.</p>
    <?php else: ?>
      <table>
        <tr><th>Product</th><th>Description</th><th class="num">Price</th><th class="num">In stock</th>
            <?php if ($cid): ?><th>Add to cart</th><?php endif; ?></tr>
        <?php foreach ($products as $p): ?>
          <tr>
            <td><?= h($p['name']) ?></td>
            <td><?= h($p['description']) ?></td>
            <td class="num"><?= money($p['price']) ?></td>
            <td class="num"><?= $p['stock'] ?></td>
            <?php if ($cid): ?>
              <td>
                <form class="inline" method="post">
                  <input type="hidden" name="product_id" value="<?= $p['product_id'] ?>">
                  <input type="hidden" name="cat" value="<?= $cat ?>">
                  <input type="number" name="qty" min="1" value="1">
                  <button class="small" name="action" value="add">Add to cart</button>
                </form>
              </td>
            <?php endif; ?>
          </tr>
        <?php endforeach; ?>
      </table>
    <?php endif; ?>
  <?php endif; ?>

<?php endif; ?>

<?php include 'footer.php'; ?>
