<?php
/* Person B's functions. Stubs return fake data until the real SQL is written. */

function getCart($cust_id) {
    return [['product_id' => 4, 'name' => 'MTU Hoodie', 'price' => 50.00, 'quantity' => 2]];
}

function getCartCount($cust_id) { return 0; }                       // used by header.php
function addToCart($cust_id, $product_id, $qty) { return true; }    // add to qty if already in cart
function updateCartQty($cust_id, $product_id, $qty) { return true; }
function removeFromCart($cust_id, $product_id) { return true; }

/* Returns ['ok' => true, 'order_id' => 1012]
   or      ['ok' => false, 'problems' => [ ...items with insufficient stock... ]] */
function checkout($cust_id) { return ['ok' => false, 'problems' => []]; }
