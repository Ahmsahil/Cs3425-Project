<?php
require_once("db.php");
try {
$dbh = connectDB();
echo "Connection and query successful!";
$dbh = null;
} catch (Exception $e) {
echo "Error: " . $e->getMessage();
}
?>
