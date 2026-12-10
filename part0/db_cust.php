<?php
/* Person A's functions. Stubs return fake data until the real SQL is written. */

function getCategories() {
    return [['category_id' => 1, 'name' => 'Clothing']];
}

function getProductsByCategory($cat_id) {      // active products only
    return [['product_id' => 4, 'name' => 'MTU Hoodie', 'description' => 'Hooded sweatshirt',
             'price' => 50.00, 'stock' => 36]];
}

function registerCustomer($username, $password, $first, $last, $email, $address) { return false; }
function verifyCustomerLogin($username, $password) { return false; }   // customer row or false
function changeCustomerPassword($cust_id, $old, $new) { return false; }
function getOrders($cust_id) { return []; }
function getOrderDetails($order_id) { return []; }

function verifyEmployeeLogin($username, $password) { return false; }   // row incl. must-reset flag
function setEmployeePassword($emp_id, $new) { return false; }
function getAllProducts() { return []; }
function restockProduct($emp_id, $product_id, $new_qty) { return false; }
function changePrice($emp_id, $product_id, $new_price) { return false; }
function getStockHistory($product_id) { return []; }
function getPriceHistory($product_id) { return []; }
