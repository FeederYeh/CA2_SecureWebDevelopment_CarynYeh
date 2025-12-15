<?php
// admin_ajax.php
session_start();
require_once 'config.php';
header('Content-Type: application/json; charset=utf-8');

// Only allow admins
if (!isset($_SESSION['email']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['error' => 'Forbidden']);
    exit();
}

$action = $_REQUEST['action'] ?? '';

if ($action === 'fetch_seats') {
    $movie_id = intval($_GET['movie_id'] ?? 0);
    if ($movie_id <= 0) { echo json_encode(['taken'=>[], 'blocked'=>[]]); exit(); }

    // taken seats
    $stmt = $conn->prepare("SELECT seat_number FROM bookings WHERE movie_id = ?");
    $stmt->bind_param("i", $movie_id);
    $stmt->execute();
    $res = $stmt->get_result();
    $taken = [];
    while ($r = $res->fetch_assoc()) $taken[] = (string)$r['seat_number'];

    // blocked seats
    $stmt = $conn->prepare("SELECT seat_number FROM blocked_seats WHERE movie_id = ?");
    $stmt->bind_param("i", $movie_id);
    $stmt->execute();
    $res = $stmt->get_result();
    $blocked = [];
    while ($r = $res->fetch_assoc()) $blocked[] = (string)$r['seat_number'];

    echo json_encode(['taken'=>$taken, 'blocked'=>$blocked]);
    exit();
}

if ($action === 'toggle_block' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF check
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'] ?? '')) {
        http_response_code(400);
        echo json_encode(['error'=>'Invalid CSRF token']);
        exit();
    }

    $movie_id = intval($_POST['movie_id'] ?? 0);
    $seat = trim($_POST['seat'] ?? '');
    if ($movie_id <= 0 || $seat === '') {
        http_response_code(400);
        echo json_encode(['error'=>'Invalid input']);
        exit();
    }

    // If blocked already, remove; else insert
    $stmt = $conn->prepare("SELECT id FROM blocked_seats WHERE movie_id = ? AND seat_number = ?");
    $stmt->bind_param("is", $movie_id, $seat);
    $stmt->execute();
    $r = $stmt->get_result()->fetch_assoc();

    if ($r) {
        $del = $conn->prepare("DELETE FROM blocked_seats WHERE id = ?");
        $del->bind_param("i", $r['id']);
        $del->execute();
        echo json_encode(['status'=>'unblocked','seat'=>$seat]);
        exit();
    } else {
        $ins = $conn->prepare("INSERT INTO blocked_seats (movie_id, seat_number) VALUES (?, ?)");
        $ins->bind_param("is", $movie_id, $seat);
        $ins->execute();
        echo json_encode(['status'=>'blocked','seat'=>$seat]);
        exit();
    }
}

http_response_code(400);
echo json_encode(['error'=>'Unknown action']);
exit();
