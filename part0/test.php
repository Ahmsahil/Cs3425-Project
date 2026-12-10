<?php
require 'common.php';
$title = 'Test';
include 'header.php';

try {
    $db = connectDB();
    $schema = $db->query('SELECT DATABASE()')->fetchColumn();
    echo '<p class="msg ok">DB connected. Current schema: ' . h($schema) . '</p>';
    $tables = $db->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    echo '<h2>Tables</h2><ul>';
    foreach ($tables as $t) echo '<li>' . h($t) . '</li>';
    echo '</ul>';
} catch (Exception $e) {
    echo '<p class="msg error">DB error: ' . h($e->getMessage()) . '</p>';
}
echo '<p>hashPassword("password") = ' . h(hashPassword('password')) . '</p>';

include 'footer.php';
