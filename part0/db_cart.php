<?php
function cartId($cust_id, $create = false) {
    $id = q("SELECT cart_id FROM shopping_cart WHERE customer_id = ?", [$cust_id])->fetchColumn();
    if ($id) return (int)$id;
    if (!$create) return 0;
    $id = nextId('shopping_cart', 'cart_id');
    q("INSERT INTO shopping_cart (cart_id, customer_id) VALUES (?, ?)", [$id, $cust_id]);
    return $id;
}

function getCart($cust_id) {
    return q("SELECT ci.product_id, p.product_name AS name, p.price, ci.quantity, p.stock_quantity AS stock,
                     IF(p.discontinued, 'discontinued', 'active') AS status
              FROM cart_item ci JOIN product p ON p.product_id = ci.product_id
              WHERE ci.cart_id = ? ORDER BY p.product_name", [cartId($cust_id)])->fetchAll();
}
function getCartCount($cust_id) {
    return (int)q("SELECT COALESCE(SUM(quantity), 0) FROM cart_item WHERE cart_id = ?", [cartId($cust_id)])->fetchColumn();
}
function addToCart($cust_id, $product_id, $qty) {
    $cart = cartId($cust_id, true);
    $row = q("SELECT quantity FROM cart_item WHERE cart_id = ? AND product_id = ?", [$cart, $product_id])->fetch();
    if ($row) q("UPDATE cart_item SET quantity = quantity + ? WHERE cart_id = ? AND product_id = ?", [$qty, $cart, $product_id]);
    else      q("INSERT INTO cart_item (cart_id, product_id, quantity) VALUES (?,?,?)", [$cart, $product_id, $qty]);
    return true;
}
function updateCartQty($cust_id, $product_id, $qty) {
    q("UPDATE cart_item SET quantity = ? WHERE cart_id = ? AND product_id = ?", [$qty, cartId($cust_id), $product_id]);
    return true;
}
function removeFromCart($cust_id, $product_id) {
    q("DELETE FROM cart_item WHERE cart_id = ? AND product_id = ?", [cartId($cust_id), $product_id]);
    return true;
}

function checkout($cust_id) {
    $db = connectDB();
    $cart = cartId($cust_id);
    try {
        $db->beginTransaction();
        $items = q("SELECT ci.product_id, ci.quantity, p.product_name, p.price, p.stock_quantity, p.discontinued
                    FROM cart_item ci JOIN product p ON p.product_id = ci.product_id
                    WHERE ci.cart_id = ? ORDER BY ci.product_id FOR UPDATE", [$cart])->fetchAll();
        if (!$items) { $db->rollBack(); return ['ok' => false, 'problems' => [], 'error' => 'Your cart is empty.']; }

        $problems = [];
        foreach ($items as $it) {
            if ($it['discontinued'])                         $problems[] = ['name' => $it['product_name'], 'available' => 0];
            elseif ($it['quantity'] > $it['stock_quantity']) $problems[] = ['name' => $it['product_name'], 'available' => (int)$it['stock_quantity']];
        }
        if ($problems) { $db->rollBack(); return ['ok' => false, 'problems' => $problems, 'error' => '']; }

        $total = 0;
        foreach ($items as $it) $total += $it['price'] * $it['quantity'];
        $oid = nextId('orders', 'order_id');
        q("INSERT INTO orders (order_id, customer_id, order_date, order_status, total_amount) VALUES (?, ?, NOW(), 'processing', ?)",
          [$oid, $cust_id, $total]);

        foreach ($items as $it) {
            q("INSERT INTO order_item (order_id, product_id, quantity, price_at_purchase) VALUES (?,?,?,?)",
              [$oid, $it['product_id'], $it['quantity'], $it['price']]);
            $new = $it['stock_quantity'] - $it['quantity'];
            q("UPDATE product SET stock_quantity = ? WHERE product_id = ?", [$new, $it['product_id']]);
            addHistory($it['product_id'], null, null, $it['stock_quantity'], $new, null, $cust_id, $oid);
        }
        q("DELETE FROM cart_item WHERE cart_id = ?", [$cart]);
        $db->commit();
        return ['ok' => true, 'order_id' => $oid];
    } catch (Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        return ['ok' => false, 'problems' => [], 'error' => 'Checkout failed, no order was created: ' . $e->getMessage()];
    }
}
