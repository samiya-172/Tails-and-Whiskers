<?php
session_start();
require_once 'db.php';
header("Content-Type: application/json; charset=UTF-8");

$data = json_decode(file_get_contents("php://input"), true);

if(isset($data['name']) && isset($data['email']) && isset($data['password'])) {
    $name = $conn->real_escape_string($data['name']);
    $email = $conn->real_escape_string($data['email']);
    $password = $conn->real_escape_string($data['password']);
    $phone = $conn->real_escape_string($data['phone']);

    // Check koro email ta age theke ache kina
    $check = $conn->query("SELECT * FROM users WHERE email='$email'");
    if($check->num_rows > 0) {
        echo json_encode(["status" => "error", "message" => "Email already exists!"]);
        exit;
    }

    // User add koro
    $sql = "INSERT INTO users (full_name, email, password, phone, account_status) 
            VALUES ('$name', '$email', '$password', '$phone', 'Active')";
            
    if ($conn->query($sql) === TRUE) {
        $new_user_id = $conn->insert_id;
        
        // Default role customer assign koro (role_id = 2)
        $conn->query("INSERT INTO user_roles (user_id, role_id) VALUES ($new_user_id, 2)");

        echo json_encode(["status" => "success", "message" => "Registration successful!"]);
    } else {
        echo json_encode(["status" => "error", "message" => "Error: " . $conn->error]);
    }
}
?>