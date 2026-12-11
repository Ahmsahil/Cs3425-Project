<?php
require_once 'common.php';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user = verifyCustomerLogin(trim($_POST['username']), $_POST['password']);
    if ($user) {
        $_SESSION['role']        = 'customer';
        $_SESSION['customer_id'] = $user['customer_id'];
        $_SESSION['name']        = $user['first_name'] . ' ' . $user['last_name'];
        redirect('cust_main.php');
    }
    $error = 'Wrong username or password.';
}

$title = 'Customer login';
include 'header.php';
?>
<h1>Customer login</h1>
<?php if ($error) echo "<p class='msg error'>$error</p>"; ?>

<form class="box" method="post">
  <label>Username <input name="username" required></label>
  <label>Password <input type="password" name="password" required></label>
  <button>Log in</button>
  <a class="button secondary" href="register.php">Register</a>
</form>
<p>Employees use the <a href="emp_login.php">employee login</a>.</p>

<?php include 'footer.php'; ?>
