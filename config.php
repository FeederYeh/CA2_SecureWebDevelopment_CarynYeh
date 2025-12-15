<?php
$host = "localhost"; 
$user = "root";
$password = "";
$database = "user_db";

//Create secure connection
$conn = new mysqli($host, $user, $password, $database);

//Force UTF-8 (Preventing malicious encoding exploitation)
$conn->set_charset("utf8mb4");
//Prevent malformed unicode attacks, bypass validation and XSS trickery using weird char

//Error handling
if ($conn->connect_error) {
    die("Connection Failed: ". $conn->connect_error);
}

?>