<?php
$conn = new mysqli("127.0.0.1", "root", "", "reto_iot");

if ($conn->connect_error) {
    die("Error de conexión a MySQL: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");
?>