<?php
include 'db.php';
header('Content-Type: application/json');

$res = mysqli_query($conn, "SELECT pick_count FROM draft_state WHERE id = 1");
$row = mysqli_fetch_assoc($res);

echo json_encode([
    'pick_count' => (int)($row['pick_count'] ?? 0)
]);
