<?php
header('Content-Type: application/json');
session_start();

// Database configuration
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "emergency_hotline";

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die(json_encode(["error" => "Connection failed: " . $conn->connect_error]));
}

$conn->set_charset("utf8mb4");

// Get action from request
$action = isset($_POST['action']) ? $_POST['action'] : '';

switch($action) {
    case 'check_session':
        checkSession();
        break;
    case 'login':
        handleLogin();
        break;
    case 'signup':
        handleSignup();
        break;
    case 'send_emergency':
        sendEmergency();
        break;
    case 'get_emergencies':
        getEmergencies();
        break;
    case 'resolve_emergency':
        resolveEmergency();
        break;
    case 'clear_all':
        clearAllEmergencies();
        break;
    case 'logout':
        handleLogout();
        break;
    default:
        echo json_encode(["error" => "Invalid action"]);
}

// Check if user is logged in via session
function checkSession() {
    if (isset($_SESSION['admin_id']) && isset($_SESSION['admin_username'])) {
        echo json_encode([
            "logged_in" => true,
            "username" => htmlspecialchars($_SESSION['admin_username'])
        ]);
    } else {
        echo json_encode(["logged_in" => false]);
    }
}

// Handle login
function handleLogin() {
    global $conn;
    
    $username = isset($_POST['username']) ? trim($_POST['username']) : '';
    $password = isset($_POST['password']) ? $_POST['password'] : '';
    
    if (empty($username) || empty($password)) {
        echo json_encode(["success" => false, "message" => "Username and password required"]);
        return;
    }
    
    $stmt = $conn->prepare("SELECT id, username, password FROM admins WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        // Verify password
        if (password_verify($password, $row['password'])) {
            // Set session
            $_SESSION['admin_id'] = $row['id'];
            $_SESSION['admin_username'] = $row['username'];
            echo json_encode(["success" => true, "message" => "Login successful"]);
        } else {
            echo json_encode(["success" => false, "message" => "Invalid password"]);
        }
    } else {
        echo json_encode(["success" => false, "message" => "Admin not found"]);
    }
    
    $stmt->close();
}

// Handle signup
function handleSignup() {
    global $conn;
    
    $username = isset($_POST['username']) ? trim($_POST['username']) : '';
    $password = isset($_POST['password']) ? $_POST['password'] : '';
    
    if (empty($username) || empty($password)) {
        echo json_encode(["success" => false, "message" => "Username and password required"]);
        return;
    }
    
    if (strlen($password) < 4) {
        echo json_encode(["success" => false, "message" => "Password must be at least 4 characters"]);
        return;
    }
    
    // Check if username already exists
    $check_stmt = $conn->prepare("SELECT id FROM admins WHERE username = ?");
    $check_stmt->bind_param("s", $username);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    
    if ($check_result->num_rows > 0) {
        echo json_encode(["success" => false, "message" => "Username already exists"]);
        $check_stmt->close();
        return;
    }
    $check_stmt->close();
    
    // Hash password
    $hashed_password = password_hash($password, PASSWORD_BCRYPT);
    
    // Insert new admin
    $stmt = $conn->prepare("INSERT INTO admins (username, password) VALUES (?, ?)");
    $stmt->bind_param("ss", $username, $hashed_password);
    
    if ($stmt->execute()) {
        echo json_encode(["success" => true, "message" => "Account created successfully"]);
    } else {
        echo json_encode(["success" => false, "message" => "Error creating account"]);
    }
    
    $stmt->close();
}

// Send emergency report
function sendEmergency() {
    global $conn;
    
    $name = isset($_POST['name']) ? trim($_POST['name']) : '';
    $location = isset($_POST['location']) ? trim($_POST['location']) : '';
    $message = isset($_POST['message']) ? trim($_POST['message']) : '';
    
    if (empty($name) || empty($location) || empty($message)) {
        echo json_encode(["success" => false, "message" => "All fields required"]);
        return;
    }
    
    $reported_at = date('Y-m-d H:i:s');
    
    $stmt = $conn->prepare("INSERT INTO emergencies (name, location, message, reported_at) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssss", $name, $location, $message, $reported_at);
    
    if ($stmt->execute()) {
        echo json_encode(["success" => true, "message" => "Emergency sent"]);
    } else {
        echo json_encode(["success" => false, "message" => "Error sending emergency"]);
    }
    
    $stmt->close();
}

// Get all active emergencies
function getEmergencies() {
    global $conn;
    
    // Check if user is logged in
    if (!isset($_SESSION['admin_id'])) {
        echo json_encode([]);
        return;
    }
    
    $result = $conn->query("SELECT id, name, location, message, reported_at FROM emergencies WHERE resolved = 0 ORDER BY reported_at DESC");
    
    $emergencies = [];
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $emergencies[] = [
                'id' => $row['id'],
                'name' => htmlspecialchars($row['name']),
                'location' => htmlspecialchars($row['location']),
                'message' => htmlspecialchars($row['message']),
                'reported_at' => $row['reported_at']
            ];
        }
    }
    
    echo json_encode($emergencies);
}

// Resolve emergency
function resolveEmergency() {
    global $conn;
    
    // Check if user is logged in
    if (!isset($_SESSION['admin_id'])) {
        echo json_encode(["success" => false, "message" => "Not logged in"]);
        return;
    }
    
    $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
    
    if ($id <= 0) {
        echo json_encode(["success" => false, "message" => "Invalid emergency ID"]);
        return;
    }
    
    $stmt = $conn->prepare("UPDATE emergencies SET resolved = 1 WHERE id = ?");
    $stmt->bind_param("i", $id);
    
    if ($stmt->execute()) {
        echo json_encode(["success" => true, "message" => "Emergency resolved"]);
    } else {
        echo json_encode(["success" => false, "message" => "Error resolving emergency"]);
    }
    
    $stmt->close();
}

// Clear all emergencies
function clearAllEmergencies() {
    global $conn;
    
    // Check if user is logged in
    if (!isset($_SESSION['admin_id'])) {
        echo json_encode(["success" => false, "message" => "Not logged in"]);
        return;
    }
    
    if ($conn->query("DELETE FROM emergencies")) {
        echo json_encode(["success" => true, "message" => "All emergencies cleared"]);
    } else {
        echo json_encode(["success" => false, "message" => "Error clearing emergencies"]);
    }
}

// Handle logout
function handleLogout() {
    session_destroy();
    echo json_encode(["success" => true, "message" => "Logged out"]);
}

$conn->close();
?>
