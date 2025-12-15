<?php
require_once 'config.php';

$movie_id = intval($_GET['movie_id'] ?? 0);
$out = [];

// 1. Load seats already booked
$stmt = $conn->prepare("SELECT seat_number FROM bookings WHERE movie_id = ?");
$stmt->bind_param("i", $movie_id);
$stmt->execute();
$res = $stmt->get_result();
while ($r = $res->fetch_assoc()) {
    $out[] = $r['seat_number'];  // "A1", "B3"
}

// 2. Load seats blocked by admin
$stmt = $conn->prepare("SELECT seat_number FROM blocked_seats WHERE movie_id = ?");
$stmt->bind_param("i", $movie_id);
$stmt->execute();
$res2 = $stmt->get_result();
while ($r2 = $res2->fetch_assoc()) {
    $out[] = $r2['seat_number'];  // "A1", "B3"
}

// Output JSON list of strings
header('Content-Type: application/json');
echo json_encode(array_values(array_unique($out)));
