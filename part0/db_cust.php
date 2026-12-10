<?php
function nextId($table, $col) {
    return (int)q("SELECT COALESCE(MAX($col), 0) + 1 FROM $table")->fetchColumn();
}

function addHistory($product_id, $old_price, $new_price, $old_stock, $new_stock, $emp_id, $cust_id, $order_id) {
    q("INSERT INTO product_history (history_id, product_id, action, employee_id, customer_id, order_id, change_time,
                                    old_price, new_price, old_stock, new_stock)
       VALUES (?, ?, 'UPDATE', ?, ?, ?, NOW(), ?, ?, ?, ?)",
      [nextId('product_history', 'history_id'), $product_id, $emp_id, $cust_id, $order_id,
       $old_price, $new_price, $old_stock, $new_stock]);
}

function getCategories() {
    return q("SELECT category_id, category_name AS name FROM category ORDER BY category_name")->fetchAll();
}
function getProductsByCategory($cat_id) {
    return q("SELECT product_id, product_name AS name, description, price, stock_quantity AS stock
              FROM product WHERE category_id = ? AND discontinued = 0 ORDER BY product_name", [$cat_id])->fetchAll();
}
function getProduct($product_id) {
    return q("SELECT product_id, product_name AS name, price, stock_quantity AS stock,
                     IF(discontinued, 'discontinued', 'active') AS status
              FROM product WHERE product_id = ?", [$product_id])->fetch();
}

function registerCustomer($username, $password, $first, $last, $email, $address) {
    if (q("SELECT 1 FROM customer WHERE username = ? OR email = ?", [$username, $email])->fetch()) return false;
    q("INSERT INTO customer (customer_id, username, password, first_name, last_name, email, shipping_address)
       VALUES (?,?,?,?,?,?,?)",
      [nextId('customer', 'customer_id'), $username, hashPassword($password), $first, $last, $email, $address]);
    return true;
}
function checkPassword($hash, $plain) {
    return $hash !== false && hash_equals(strtolower($hash), hashPassword($plain));
}
function verifyCustomerLogin($username, $password) {
    $row = q("SELECT customer_id, first_name, last_name, password FROM customer WHERE username = ?", [$username])->fetch();
    return ($row && checkPassword($row['password'], $password)) ? $row : false;
}
function changeCustomerPassword($cust_id, $old, $new) {
    $hash = q("SELECT password FROM customer WHERE customer_id = ?", [$cust_id])->fetchColumn();
    if (!checkPassword($hash, $old)) return false;
    q("UPDATE customer SET password = ? WHERE customer_id = ?", [hashPassword($new), $cust_id]);
    return true;
}
function getOrders($cust_id) {
    return q("SELECT order_id, order_date AS order_time, order_status AS status, total_amount FROM orders
              WHERE customer_id = ? ORDER BY order_date DESC, order_id DESC", [$cust_id])->fetchAll();
}
function getOrderDetails($order_id) {
    return q("SELECT oi.product_id, p.product_name AS name, oi.price_at_purchase AS unit_price, oi.quantity
              FROM order_item oi JOIN product p ON p.product_id = oi.product_id
              WHERE oi.order_id = ? ORDER BY oi.product_id", [$order_id])->fetchAll();
}

function verifyEmployeeLogin($username, $password) {
    $row = q("SELECT employee_id, username, password, must_change_password FROM employee WHERE username = ?", [$username])->fetch();
    return ($row && checkPassword($row['password'], $password)) ? $row : false;
}
function setEmployeePassword($emp_id, $new) {
    q("UPDATE employee SET password = ?, must_change_password = 0 WHERE employee_id = ?", [hashPassword($new), $emp_id]);
    return true;
}
function getAllProducts() {
    return q("SELECT p.product_id, p.product_name AS name, c.category_name, p.price, p.stock_quantity AS stock,
                     p.restock_threshold AS reorder_threshold, IF(p.discontinued, 'discontinued', 'active') AS status
              FROM product p JOIN category c ON c.category_id = p.category_id ORDER BY p.product_id")->fetchAll();
}
function updateProduct($emp_id, $product_id, $col, $new) {
    $db = connectDB();
    $db->beginTransaction();
    try {
        $old = q("SELECT $col FROM product WHERE product_id = ? FOR UPDATE", [$product_id])->fetchColumn();
        if ($old === false) { $db->rollBack(); return false; }
        q("UPDATE product SET $col = ? WHERE product_id = ?", [$new, $product_id]);
        if ($col == 'price') addHistory($product_id, $old, $new, null, null, $emp_id, null, null);
        else                 addHistory($product_id, null, null, $old, $new, $emp_id, null, null);
        $db->commit();
        return true;
    } catch (Throwable $e) { $db->rollBack(); throw $e; }
}
function restockProduct($emp_id, $product_id, $new_qty) { return updateProduct($emp_id, $product_id, 'stock_quantity', $new_qty); }
function changePrice($emp_id, $product_id, $new_price)  { return updateProduct($emp_id, $product_id, 'price', $new_price); }
function getStockHistory($product_id) {
    return q("SELECT h.change_time AS changed_at, h.action, h.old_stock, h.new_stock, h.order_id,
                     COALESCE(e.username, c.username, 'system') AS by_name,
                     IF(h.employee_id IS NOT NULL, 'employee', IF(h.customer_id IS NOT NULL, 'customer', '-')) AS by_type
              FROM product_history h
              LEFT JOIN employee e ON e.employee_id = h.employee_id
              LEFT JOIN customer c ON c.customer_id = h.customer_id
              WHERE h.product_id = ? AND h.new_stock IS NOT NULL AND NOT (h.old_stock <=> h.new_stock)
              ORDER BY h.change_time, h.history_id", [$product_id])->fetchAll();
}
function getPriceHistory($product_id) {
    return q("SELECT h.change_time AS changed_at, h.action, h.old_price, h.new_price,
                     COALESCE(e.username, 'system') AS by_name
              FROM product_history h LEFT JOIN employee e ON e.employee_id = h.employee_id
              WHERE h.product_id = ? AND h.new_price IS NOT NULL AND NOT (h.old_price <=> h.new_price)
              ORDER BY h.change_time, h.history_id", [$product_id])->fetchAll();
}
