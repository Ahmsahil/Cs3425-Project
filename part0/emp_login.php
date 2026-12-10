<?php
require_once 'common.php';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $emp = verifyEmployeeLogin(trim($_POST['username']), $_POST['password']);
    if ($emp) {
        $_SESSION['role']        = 'employee';
        $_SESSION['employee_id'] = $emp['employee_id'];
        $_SESSION['name']        = $emp['username'];
        $_SESSION['must_change'] = $emp['must_change_password'] == 1;
        redirect('emp_main.php');
    }
    $error = 'Wrong username or password.';
}

$title = 'Employee login';
include 'header.php';
?>
<h1>Employee login</h1>
<?php if ($error) echo "<p class='msg error'>$error</p>"; ?>

<form class="box" method="post">
  <label>Username <input name="username" required></label>
  <label>Password <input type="password" name="password" required></label>
  <button>Log in</button>
</form>

<?php include 'footer.php'; ?>
