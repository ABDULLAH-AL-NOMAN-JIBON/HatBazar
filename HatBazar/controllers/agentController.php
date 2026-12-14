<?php
session_start();
include '../config/database.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'agent') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized access.']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'sendMessage') {
    $receiverId = filter_var($_POST['farmerId'] ?? null, FILTER_VALIDATE_INT);
    $message = trim($_POST['message'] ?? '');
    $roleStmt = $conn->prepare("SELECT id FROM users WHERE id = ? AND role = 'farmer'");
    $roleStmt->bind_param('i', $receiverId);
    $roleStmt->execute();
    $roleResult = $roleStmt->get_result();

    if (!$receiverId || $message === '' || $roleResult->num_rows !== 1) {
        echo json_encode(['success' => false, 'message' => 'Invalid message.']);
        exit();
    }

    $stmt = $conn->prepare("INSERT INTO messages (sender_id, receiver_id, message) VALUES (?, ?, ?)");
    $stmt->bind_param('iis', $_SESSION['user_id'], $receiverId, $message);
    $ok = $stmt->execute();
    echo json_encode(['success' => $ok, 'message' => $ok ? 'Message sent.' : 'Could not send message.']);
    $stmt->close();
    exit();
}

if (isset($_GET['farmerId'])) {
    $farmerId = filter_var($_GET['farmerId'], FILTER_VALIDATE_INT);
    $sql = "SELECT m.id, m.message, m.timestamp AS sent_at, u.username AS sender
            FROM messages m JOIN users u ON m.sender_id = u.id
            WHERE ((m.sender_id = ? AND m.receiver_id = ?) OR (m.sender_id = ? AND m.receiver_id = ?))
              AND EXISTS (SELECT 1 FROM users WHERE id = ? AND role = 'farmer')
            ORDER BY m.timestamp ASC";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('iiiii', $_SESSION['user_id'], $farmerId, $farmerId, $_SESSION['user_id'], $farmerId);
    $stmt->execute();
    $result = $stmt->get_result();
    echo json_encode(['success' => true, 'messages' => $result->fetch_all(MYSQLI_ASSOC)]);
    exit();
}

http_response_code(400);
echo json_encode(['success' => false, 'message' => 'Invalid request.']);
?>
