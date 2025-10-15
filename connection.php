<?php
    // Database connection
    $servername = 'localhost';
    $username = 'root';
    $pass = '';
    $db = 'test';

    $conn = new mysqli($servername, $username, $pass, $db);
    if($conn->connect_error) {
        die("Error connecting to the database: " . $conn->connect_error);
    }
?>