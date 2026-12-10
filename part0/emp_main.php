<?php
require_once 'common.php';
require_login('employee');
$eid = $_SESSION['employee_id'];
$pid = (int)($_GET['pid'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'];
    $pid    = (int)($_POST['product_id'] ?? 0);

    if ($action == 'logout') {
        session_destroy();
        session_start();
        flash('You have been logged out.');
        redirect('emp_login.php');
    }

    if ($action == 'setpw') {
        $new = $_POST['new'];
        if (strlen($new) < 8)            flash('The password must be at least 8 characters.', 'error');
        elseif ($new !== $_POST['new2']) flash('The two passwords do not match.', 'error');
        else {
            setEmployeePassword($eid, $new);
            $_SESSION['must_change'] = false;
            flash('Your password was set.');
        }
        redirect('emp_main.php');
    }

    if ($_SESSION['must_change']) redirect('emp_main.php');

    if ($action == 'restock') {
        $n = $_POST['new_stock'];
        if (!ctype_digit($n)) flash('Stock must be a whole number, 0 or more.', 'error');
        else {
            restockProduct($eid, $pid, (int)$n);
            flash('Stock updated.');
        }
    }

    if ($action == 'price') {
        $n = $_POST['new_price'];
        if (!is_numeric($n) || $n <= 0) flash('Enter a price greater than 0.', 'error');
        else {
            changePrice($eid, $pid, round($n, 2));
            flash('Price updated.');
        }
    }

    redirect("emp_main.php?pid=$pid");
}

$title = 'Employee';
include 'header.php';
?>

<?php if ($_SESSION['must_change']): ?>
  <h1>Set your new password</h1>
  <p>This is your first login. Please replace the temporary password you received.</p>
  <form class="box" method="post">
    <label>New password (at least 8 characters) <input type="password" name="new" required></label>
    <label>Confirm new password <input type="password" name="new2" required></label>
    <button name="action" value="setpw">Set password</button>
  </form>

<?php elseif (($_GET['p'] ?? '') == 'logout'): ?>
  <h1>Log out</h1>
  <p>Do you really want to log out?</p>
  <form class="box" method="post">
    <button name="action" value="logout">Log out</button>
    <a class="button secondary" href="emp_main.php">Stay logged in</a>
  </form>

<?php else: ?>
  <h1>Employee main page</h1>
  <p class="hint">Select a product to change its price, restock it, or view its history.</p>
  <table>
    <tr><th>ID</th><th>Product</th><th>Category</th><th class="num">Price</th><th class="num">Stock</th>
        <th class="num">Threshold</th><th>Status</th><th></th></tr>
    <?php $selected = null;
    foreach (getAllProducts() as $p):
        if ($p['product_id'] == $pid) $selected = $p; ?>
      <tr <?= $p['product_id'] == $pid ? 'class="selected"' : '' ?>>
        <td><?= $p['product_id'] ?></td>
        <td><?= h($p['name']) ?></td>
        <td><?= h($p['category_name']) ?></td>
        <td class="num"><?= money($p['price']) ?></td>
        <td class="num"><?= $p['stock'] ?> <?= $p['stock'] < $p['reorder_threshold'] ? '<span class="warn">low</span>' : '' ?></td>
        <td class="num"><?= $p['reorder_threshold'] ?></td>
        <td><?= h($p['status']) ?></td>
        <td><a href="emp_main.php?pid=<?= $p['product_id'] ?>">Select</a></td>
      </tr>
    <?php endforeach; ?>
  </table>

  <?php if ($selected): ?>
    <h2><?= h($selected['name']) ?> (product <?= $pid ?>)</h2>
    <div class="cols">
      <form class="box" method="post">
        <h3>Change price</h3>
        <input type="hidden" name="product_id" value="<?= $pid ?>">
        <label>New price ($) <input type="number" name="new_price" step="0.01" min="0.01" value="<?= $selected['price'] ?>" required></label>
        <button name="action" value="price">Save price</button>
      </form>
      <form class="box" method="post">
        <h3>Restock</h3>
        <input type="hidden" name="product_id" value="<?= $pid ?>">
        <label>New stock quantity (now <?= $selected['stock'] ?>) <input type="number" name="new_stock" min="0" value="<?= $selected['stock'] ?>" required></label>
        <button name="action" value="restock">Save stock</button>
      </form>
    </div>

    <h3>Stock history</h3>
    <table>
      <tr><th>When</th><th>Action</th><th class="num">Old stock</th><th class="num">New stock</th><th class="num">Change</th><th>By</th><th>Order</th></tr>
      <?php foreach (getStockHistory($pid) as $r):
          $change = $r['new_stock'] - (int)$r['old_stock']; ?>
        <tr>
          <td><?= h($r['changed_at']) ?></td>
          <td><?= h($r['action']) ?></td>
          <td class="num"><?= $r['old_stock'] ?? '—' ?></td>
          <td class="num"><?= $r['new_stock'] ?></td>
          <td class="num"><?= $change > 0 ? "+$change" : $change ?></td>
          <td><?= h($r['by_name']) ?> (<?= $r['by_type'] ?>)</td>
          <td><?= $r['order_id'] ?></td>
        </tr>
      <?php endforeach; ?>
    </table>

    <h3>Price history</h3>
    <table>
      <tr><th>When</th><th>Action</th><th class="num">Old price</th><th class="num">New price</th><th class="num">Change</th><th>By</th></tr>
      <?php foreach (getPriceHistory($pid) as $r):
          $old = (float)$r['old_price'];
          $new = (float)$r['new_price'];
          $percent = $old > 0 ? sprintf('%+.1f%%', ($new - $old) / $old * 100) : '—'; ?>
        <tr>
          <td><?= h($r['changed_at']) ?></td>
          <td><?= h($r['action']) ?></td>
          <td class="num"><?= $old > 0 ? money($old) : '—' ?></td>
          <td class="num"><?= money($new) ?></td>
          <td class="num"><?= $percent ?></td>
          <td><?= h($r['by_name']) ?></td>
        </tr>
      <?php endforeach; ?>
    </table>
  <?php endif; ?>

<?php endif; ?>

<?php include 'footer.php'; ?>
