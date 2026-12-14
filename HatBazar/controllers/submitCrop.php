<?php
session_start();
include '../config/database.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit();
}

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'farmer') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized access.']);
    exit();
}

$required = ['cropName', 'quantity', 'price', 'location', 'contact', 'deliveryTime', 'transactionMethod'];
foreach ($required as $field) {
    if (!isset($_POST[$field]) || trim($_POST[$field]) === '') {
        echo json_encode(['success' => false, 'message' => 'All fields are required.']);
        exit();
    }
}

$cropName = trim($_POST['cropName']);
$quantity = filter_var($_POST['quantity'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$price = filter_var($_POST['price'], FILTER_VALIDATE_FLOAT, ['options' => ['decimal' => 1, 'min_range' => 0.01]]);
$location = trim($_POST['location']);
$contact = trim($_POST['contact']);
$deliveryTime = trim($_POST['deliveryTime']);
$transactionMethod = trim($_POST['transactionMethod']);

$locations = ['Dhaka', 'Khulna', 'Sylhet', 'Mymensingh', 'Rajshahi', 'Barishal'];
$methods = ['Cash on Delivery', 'Bkash', 'Bank Transfer'];

if ($quantity === false || $price === false || !in_array($location, $locations, true) || !in_array($transactionMethod, $methods, true)) {
    echo json_encode(['success' => false, 'message' => 'Invalid crop details.']);
    exit();
}

$sql = "INSERT INTO products (farmer_id, crop_name, quantity, price, location, contact, delivery_time, transaction_method) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
$stmt = $conn->prepare($sql);
$farmerId = (int)$_SESSION['user_id'];
$quantityInt = (int)$quantity;
$priceFloat = (float)$price;
$stmt->bind_param("isidssss", $farmerId, $cropName, $quantityInt, $priceFloat, $location, $contact, $deliveryTime, $transactionMethod);

try {
    $stmt->execute();
    echo json_encode(['success' => true, 'message' => 'Crop details submitted successfully.']);
} catch (mysqli_sql_exception $e) {
    echo json_encode(['success' => false, 'message' => 'Could not submit crop details.']);
} finally {
    $stmt->close();
    $conn->close();
}
?>