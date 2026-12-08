<?php
require_once 'db.php';
header("Content-Type: application/json; charset=UTF-8");

$action = isset($_GET['action']) ? $_GET['action'] : '';

// 1. ADD PET
if ($action == 'add_pet' && $_SERVER['REQUEST_METHOD'] == 'POST') {
    $data = json_decode(file_get_contents("php://input"), true);
    $name = $conn->real_escape_string($data['name']);
    $species = $conn->real_escape_string($data['species']);
    $owner_id = intval($data['owner_id']);

    $check_sql = "SELECT COUNT(*) as total FROM pets";
    $check_result = $conn->query($check_sql);
    $current_total = $check_result->fetch_assoc()['total'];

    if ($current_total >= 20) {
        echo json_encode(["status" => "error", "message" => "Sorry, our pet care center is full! Maximum capacity is 20."]);
        exit;
    }

    $sql = "INSERT INTO pets (pet_name, species, owner_id, registration_date) VALUES ('$name', '$species', '$owner_id', CURDATE())";
    if ($conn->query($sql) === TRUE) {
        echo json_encode(["status" => "success", "message" => "Pet added successfully!"]);
    } else {
        echo json_encode(["status" => "error", "message" => "Error: " . $conn->error]);
    }
    exit;
}

// 2. GET PETS
if ($action == 'get_pets') {
    $sql = "SELECT p.pet_id as id, p.pet_name as name, p.species, u.full_name as owner 
            FROM pets p 
            INNER JOIN users u ON p.owner_id = u.user_id 
            ORDER BY p.pet_id DESC";
    $result = $conn->query($sql);
    $pets = [];
    if ($result->num_rows > 0) {
        while($row = $result->fetch_assoc()) { $pets[] = $row; }
    }
    echo json_encode($pets);
    exit;
}

// 3. GET SERVICES (Fixed: Species filter + target_species column)
if ($action == 'get_services') {
    $sql = "SELECT service_id as id, service_name as name, price, target_species FROM services";
    
    if (isset($_GET['species']) && $_GET['species'] != '') {
        $species = $conn->real_escape_string($_GET['species']);
        $sql = "SELECT service_id as id, service_name as name, price, target_species 
                FROM services 
                WHERE target_species = 'All' OR target_species = '$species'";
    }
    
    $result = $conn->query($sql);
    $services = [];
    if ($result->num_rows > 0) {
        while($row = $result->fetch_assoc()) { $services[] = $row; }
    }
    echo json_encode($services);
    exit;
}

// 4. BOOK SERVICE
if ($action == 'book_service' && $_SERVER['REQUEST_METHOD'] == 'POST') {
    $data = json_decode(file_get_contents("php://input"), true);
    $pet_id = intval($data['pet_id']);
    $service_ids = $data['service_ids'];
    $booking_date = $conn->real_escape_string($data['booking_date']);
    $owner_id = intval($data['owner_id']);

    $sql = "INSERT INTO bookings (pet_id, owner_id, booking_date, status) VALUES ('$pet_id', '$owner_id', '$booking_date', 'Confirmed')";
    
    if ($conn->query($sql) === TRUE) {
        $booking_id = $conn->insert_id; 
        $all_success = true;
        foreach($service_ids as $s_id) {
            $s_id = intval($s_id);
            $sql2 = "INSERT INTO booking_services (booking_id, service_id, unit_price) 
                     VALUES ('$booking_id', '$s_id', (SELECT price FROM services WHERE service_id = '$s_id'))";
            if (!$conn->query($sql2)) {
                $all_success = false;
                break;
            }
        }
        if ($all_success) {
            echo json_encode(["status" => "success", "message" => "Booking Confirmed!"]);
        } else {
            echo json_encode(["status" => "error", "message" => "Error: " . $conn->error]);
        }
    } else {
        echo json_encode(["status" => "error", "message" => "Error: " . $conn->error]);
    }
    exit;
}

// 5. TOP USER
if ($action == 'top_user') {
    $sql = "SELECT u.full_name, (SELECT COUNT(*) FROM pets p WHERE p.owner_id = u.user_id) as pet_count FROM users u ORDER BY pet_count DESC LIMIT 1";
    $result = $conn->query($sql);
    echo json_encode($result->fetch_assoc());
    exit;
}

// 6. TOP SERVICES
if ($action == 'top_services') {
    $sql = "SELECT s.service_name, SUM(bs.unit_price) AS Total_Revenue
            FROM services s JOIN booking_services bs ON s.service_id = bs.service_id
            GROUP BY s.service_name HAVING Total_Revenue > 0 ORDER BY Total_Revenue DESC";
    $result = $conn->query($sql);
    $data = [];
    while($row = $result->fetch_assoc()) { $data[] = $row; }
    echo json_encode($data);
    exit;
}

// 7. GET MY PETS
if ($action == 'get_my_pets' && isset($_GET['owner_id'])) {
    $owner_id = intval($_GET['owner_id']);
    $sql = "SELECT pet_id as id, pet_name as name, species FROM pets WHERE owner_id = $owner_id ORDER BY pet_id DESC";
    $result = $conn->query($sql);
    $pets = [];
    while($row = $result->fetch_assoc()) { $pets[] = $row; }
    echo json_encode($pets);
    exit;
}

// 8. GET ALL BOOKINGS
if ($action == 'get_all_bookings') {
    $sql = "SELECT b.booking_id, p.pet_name, u.full_name as owner, b.booking_date, b.status,
            GROUP_CONCAT(s.service_name SEPARATOR ', ') as services
            FROM bookings b JOIN pets p ON b.pet_id = p.pet_id JOIN users u ON b.owner_id = u.user_id
            LEFT JOIN booking_services bs ON b.booking_id = bs.booking_id LEFT JOIN services s ON bs.service_id = s.service_id
            GROUP BY b.booking_id ORDER BY b.booking_id DESC";
    $result = $conn->query($sql);
    $data = [];
    while($row = $result->fetch_assoc()) { $data[] = $row; }
    echo json_encode($data);
    exit;
}

// 9. CHECK CAPACITY
if ($action == 'check_capacity') {
    $sql = "SELECT COUNT(*) as total FROM pets";
    $result = $conn->query($sql);
    $row = $result->fetch_assoc();
    $total = $row['total'];
    $max_capacity = 20;
    $available = $max_capacity - $total;
    echo json_encode([
        "total_pets" => $total, "max_capacity" => $max_capacity, "available_space" => $available,
        "status" => ($available > 0) ? "space_available" : "full"
    ]);
    exit;
}

// 10. GET ALL CUSTOMERS
if ($action == 'get_all_customers') {
    $sql = "SELECT u.user_id, u.full_name, u.email, u.phone,
            (SELECT COUNT(*) FROM pets p WHERE p.owner_id = u.user_id) as total_pets,
            (SELECT IFNULL(SUM(p.amount),0) FROM payments p JOIN bookings b ON p.booking_id = b.booking_id 
             WHERE b.owner_id = u.user_id AND p.payment_status = 'Completed') as total_expense
            FROM users u JOIN user_roles ur ON u.user_id = ur.user_id JOIN roles r ON ur.role_id = r.role_id
            WHERE r.role_name = 'customer' ORDER BY u.user_id DESC";
    $result = $conn->query($sql);
    $data = [];
    while($row = $result->fetch_assoc()) { $data[] = $row; }
    echo json_encode($data);
    exit;
}

// 11. GET CUSTOMER DETAILS
if ($action == 'get_customer_details' && isset($_GET['user_id'])) {
    $user_id = intval($_GET['user_id']);
    $pet_sql = "SELECT pet_name, species, registration_date FROM pets WHERE owner_id = $user_id";
    $pet_result = $conn->query($pet_sql);
    $pets = [];
    while($row = $pet_result->fetch_assoc()) { $pets[] = $row; }
    
    $book_sql = "SELECT b.booking_date, b.status, GROUP_CONCAT(s.service_name SEPARATOR ', ') as services
                 FROM bookings b LEFT JOIN booking_services bs ON b.booking_id = bs.booking_id LEFT JOIN services s ON bs.service_id = s.service_id
                 WHERE b.owner_id = $user_id GROUP BY b.booking_id";
    $book_result = $conn->query($book_sql);
    $bookings = [];
    while($row = $book_result->fetch_assoc()) { $bookings[] = $row; }
    echo json_encode(["pets" => $pets, "bookings" => $bookings]);
    exit;
}

// 12. GET USER HISTORY
if ($action == 'get_user_history' && isset($_GET['user_id'])) {
    $user_id = intval($_GET['user_id']);
    $user_sql = "SELECT full_name, email, phone FROM users WHERE user_id = $user_id";
    $user_data = $conn->query($user_sql)->fetch_assoc();
    
    $pets_sql = "SELECT pet_name, species, registration_date FROM pets WHERE owner_id = $user_id";
    $pets_result = $conn->query($pets_sql);
    $pets = [];
    while($row = $pets_result->fetch_assoc()) { $pets[] = $row; }
    
    $book_sql = "SELECT b.booking_date, b.status, GROUP_CONCAT(s.service_name SEPARATOR ', ') as services
                 FROM bookings b LEFT JOIN booking_services bs ON b.booking_id = bs.booking_id LEFT JOIN services s ON bs.service_id = s.service_id
                 WHERE b.owner_id = $user_id GROUP BY b.booking_id";
    $book_result = $conn->query($book_sql);
    $bookings = [];
    while($row = $book_result->fetch_assoc()) { $bookings[] = $row; }
    echo json_encode(["user_info" => $user_data, "pets" => $pets, "bookings" => $bookings]);
    exit;
}

// 13. GET ALL PAYMENTS
if ($action == 'get_all_payments') {
    $sql = "SELECT p.payment_id, p.booking_id, u.full_name as owner, 
            GROUP_CONCAT(s.service_name SEPARATOR ', ') as services, p.amount, p.payment_method, p.payment_status, p.payment_date
            FROM payments p JOIN bookings b ON p.booking_id = b.booking_id JOIN users u ON b.owner_id = u.user_id
            LEFT JOIN booking_services bs ON b.booking_id = bs.booking_id LEFT JOIN services s ON bs.service_id = s.service_id
            GROUP BY p.payment_id ORDER BY p.payment_id DESC";
    $result = $conn->query($sql);
    $data = [];
    while($row = $result->fetch_assoc()) { $data[] = $row; }
    echo json_encode($data);
    exit;
}

// 14. UPDATE PAYMENT STATUS
if ($action == 'update_payment_status' && $_SERVER['REQUEST_METHOD'] == 'POST') {
    $data = json_decode(file_get_contents("php://input"), true);
    $payment_id = intval($data['payment_id']);
    $status = $conn->real_escape_string($data['status']);
    $sql = "UPDATE payments SET payment_status = '$status' WHERE payment_id = $payment_id";
    if ($conn->query($sql) === TRUE) {
        echo json_encode(["status" => "success", "message" => "Payment status updated!"]);
    } else {
        echo json_encode(["status" => "error", "message" => "Error: " . $conn->error]);
    }
    exit;
}

// 15. ADD SERVICE (Admin er jonno)
if ($action == 'add_service' && $_SERVER['REQUEST_METHOD'] == 'POST') {
    $data = json_decode(file_get_contents("php://input"), true);
    $name = $conn->real_escape_string($data['name']);
    $price = floatval($data['price']);
    $species = $conn->real_escape_string($data['species']);

    $sql = "INSERT INTO services (service_name, price, target_species) VALUES ('$name', $price, '$species')";
    if ($conn->query($sql) === TRUE) {
        echo json_encode(["status" => "success", "message" => "Service added!"]);
    } else {
        echo json_encode(["status" => "error", "message" => "Error: " . $conn->error]);
    }
    exit;
}

// 16. DELETE SERVICE (Admin er jonno)
if ($action == 'delete_service' && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $conn->query("DELETE FROM booking_services WHERE service_id = $id");
    $sql = "DELETE FROM services WHERE service_id = $id";
    if ($conn->query($sql) === TRUE) {
        echo json_encode(["status" => "success", "message" => "Service deleted!"]);
    } else {
        echo json_encode(["status" => "error", "message" => "Error deleting service"]);
    }
    exit;
}

// 17. DELETE PET (Admin er jonno)
if ($action == 'delete_pet' && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $sql = "DELETE FROM pets WHERE pet_id = $id";
    if ($conn->query($sql) === TRUE) {
        echo json_encode(["status" => "success", "message" => "Pet deleted!"]);
    } else {
        echo json_encode(["status" => "error", "message" => "Error deleting pet"]);
    }
    exit;
}
?>