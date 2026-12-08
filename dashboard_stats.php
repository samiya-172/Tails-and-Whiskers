<?php
require_once 'db.php';
header("Content-Type: application/json; charset=UTF-8");

// 1. Total Pets
$pets_query = "SELECT COUNT(*) as total_pets FROM pets";
$pets_result = $conn->query($pets_query)->fetch_assoc();

// 2. Total Bookings
$bookings_query = "SELECT COUNT(*) as total_bookings FROM bookings";
$bookings_result = $conn->query($bookings_query)->fetch_assoc();

// 3. Total Income (Payment Complete hole)
$income_query = "SELECT SUM(amount) as total_income FROM payments WHERE payment_status = 'Completed'";
$income_result = $conn->query($income_query)->fetch_assoc();

// Jodi table khali thake, tokhon income 0 dekhabe
$total_income = $income_result['total_income'] ?? 0;
if($total_income == null) {
    $total_income = 0;
}

// Result JSON akare pathao
echo json_encode([
    "total_pets" => $pets_result['total_pets'] ?? 0,
    "total_bookings" => $bookings_result['total_bookings'] ?? 0,
    "total_income" => $total_income
]);
?>