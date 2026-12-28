<?php

// One time zone for PHP and MySQL, so both agree on what "today" is.
// app.js uses the same one.
date_default_timezone_set('Africa/Cairo');

$host = "localhost";
$dbname = "irregular_income";
$username = "root";
$password = "";

try {

    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password
    );

    $pdo->setAttribute(
        PDO::ATTR_ERRMODE,
        PDO::ERRMODE_EXCEPTION
    );

    $pdo->setAttribute(
        PDO::ATTR_DEFAULT_FETCH_MODE,
        PDO::FETCH_ASSOC
    );

    // MySQL gets the offset, such as +02:00, because XAMPP does not install zone names.
    $pdo->exec("SET time_zone = '" . date('P') . "'");

} catch (PDOException $e) {

    die("Database connection failed.");

}
