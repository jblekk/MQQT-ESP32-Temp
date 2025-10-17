<?php
// --- 1. Database Configuration ---
$servername = "localhost";
$username = "your_db_username"; // e.g., "esp32_user"
$password = "your_db_password"; // e.g., "SecurePass123"
$dbname = "sensor_data_db";    // e.g., "iot_data"

// --- 2. Check Request Method ---
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    // Only respond to POST requests from the ESP32
    http_response_code(405);
    echo json_encode(["message" => "Method not allowed. Only POST is accepted."]);
    exit();
}

// --- 3. Read and Decode JSON Payload ---
// Read the raw body of the POST request
$json_data = file_get_contents('php://input');

// Decode the JSON string into a PHP associative array
$data = json_decode($json_data, true);

// Check if decoding was successful and if required keys exist
if ($data === null || !isset($data['device_id']) || !isset($data['temperature'])) {
    http_response_code(400); // Bad Request
    echo json_encode(["message" => "Invalid JSON payload or missing device_id/temperature."]);
    exit();
}

// Extract and sanitize the data
$device_id = $data['device_id'];
$temperature = (float) $data['temperature']; // Ensure it's treated as a floating-point number

// --- 4. Database Connection and Insertion ---
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    http_response_code(500); // Internal Server Error
    echo json_encode(["message" => "Connection failed: " . $conn->connect_error]);
    exit();
}

// Use Prepared Statements to prevent SQL Injection
$stmt = $conn->prepare("INSERT INTO temperature_logs (device_id, temperature) VALUES (?, ?)");

// Bind parameters (s = string, d = double/float)
$stmt->bind_param("sd", $device_id, $temperature);

if ($stmt->execute()) {
    http_response_code(200); // OK
    echo json_encode(["message" => "Data successfully received and logged.", "status" => "success"]);
} else {
    http_response_code(500); // Internal Server Error
    echo json_encode(["message" => "Error executing statement: " . $stmt->error]);
}

// Close statement and connection
$stmt->close();
$conn->close();

?>