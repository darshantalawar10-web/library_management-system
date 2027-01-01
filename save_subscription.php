<?php
session_start();
require_once 'config.php';

$data = json_decode(file_get_contents('php://input'), true);

if (isset($_SESSION['member_id']) && $data) {
    $member_id = $_SESSION['member_id'];
    $endpoint = $conn->real_escape_string($data['endpoint']);
    $p256dh = $conn->real_escape_string($data['keys']['p256dh']);
    $auth = $conn->real_escape_string($data['keys']['auth']);

    $check = $conn->query("SELECT * FROM push_subscriptions WHERE endpoint = '$endpoint'");
    if ($check->num_rows == 0) {
        $conn->query("INSERT INTO push_subscriptions (member_id, endpoint, p256dh, auth_key) 
                      VALUES ($member_id, '$endpoint', '$p256dh', '$auth')");
    }
    echo json_encode(['success' => true]);
}
?>
