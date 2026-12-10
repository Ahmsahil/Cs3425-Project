<?php
function connectDB() {
    static $dbh = null;
    if ($dbh === null) {
        $config = parse_ini_file("/local/my_web_files/jschmid/db.ini");
        $dbh = new PDO($config['dsn'], $config['username'], $config['password'], [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    }
    return $dbh;
}

function hashPassword($plain) {
    return hash('sha256', $plain);
}

function q($sql, $args = []) {
    $stmt = connectDB()->prepare($sql);
    $stmt->execute($args);
    return $stmt;
}