<?php
require_once 'common.php';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $first    = trim($_POST['first']);
    $last     = trim($_POST['last']);
    $email    = trim($_POST['email']);
    $address  = trim($_POST['addr']);

    if ($username == '' || $first == '' || $last == '' || $address == '') {
        $error = 'Please fill in every field.';
    } elseif (strlen($password) < 8) {
        $error = 'The password must be at least 8 characters.';
    } elseif ($password !== $_POST['password2']) {
        $error = 'The two passwords do not match.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (!registerCustomer($username, $password, $first, $last, $email, $address)) {
        $error = 'That username is already taken.';
    } else {
        flash('Your account was created. Please log in.');
        redirect('login.php');
    }
}

$title = 'Create an account';
include 'header.php';
?>
<h1>Create an account</h1>
<?php if ($error) echo "<p class='msg error'>$error</p>"; ?>

<form class="box" method="post">
  <label>Username <input name="username" required></label>
  <label>Password (at least 8 characters) <input type="password" name="password" required></label>
  <label>Confirm password <input type="password" name="password2" required></label>
  <label>First name <input name="first" required></label>
  <label>Last name <input name="last" required></label>
  <label>Email <input type="email" name="email" required></label>
  <label>Shipping address <input name="addr" required></label>
  <button>Register</button>
  <a class="button secondary" href="cust_main.php">Cancel</a>
</form>

<?php include 'footer.php'; ?>
