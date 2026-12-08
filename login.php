<?php
session_start();
require_once 'db.php';
header("Content-Type: application/json; charset=UTF-8");

$data = json_decode(file_get_contents("php://input"), true);

if(isset($data['email']) && isset($data['password'])) {
    $email = $conn->real_escape_string($data['email']);
    $password = $conn->real_escape_string($data['password']);

    // Database theke user check koro ar tar role ber koro (JOIN use kore)
    $sql = "SELECT u.user_id, u.full_name, r.role_name 
            FROM users u 
            LEFT JOIN user_roles ur ON u.user_id = ur.user_id 
            LEFT JOIN roles r ON ur.role_id = r.role_id 
            WHERE u.email = '$email' AND u.password = '$password'";
            
    $result = $conn->query($sql);

    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $_SESSION['user_id'] = $row['user_id'];
        $_SESSION['user_name'] = $row['full_name'];
        $_SESSION['role'] = $row['role_name'] ?? 'customer'; // default customer

        // Ekhane user_id ar name o pathano hoyeche
        echo json_encode([
            "status" => "success", 
            "role" => $_SESSION['role'],
            "user_id" => $_SESSION['user_id'],
            "name" => $_SESSION['user_name']
        ]);
    } else {
        echo json_encode(["status" => "error", "message" => "Invalid Email or Password!"]);
    }
} else {
    echo json_encode(["status" => "error", "message" => "Please fill all fields."]);
}
?>