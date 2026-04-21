<?php
require_once 'auth.php';
header('Content-Type: application/json');

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $data = json_decode(file_get_contents('php://input'), true);
    $target_id = intval($data['user_id'] ?? 0);

    if ($target_id > 0 && $target_id !== $user_id) {
        // Check if already following
        $stmt = $pdo->prepare("SELECT id FROM follows WHERE follower_id = ? AND following_id = ?");
        $stmt->execute([$user_id, $target_id]);
        $existing = $stmt->fetch();

        if ($existing) {
            $stmt = $pdo->prepare("DELETE FROM follows WHERE follower_id = ? AND following_id = ?");
            $stmt->execute([$user_id, $target_id]);
            $action = 'unfollowed';
        } else {
            $stmt = $pdo->prepare("INSERT INTO follows (follower_id, following_id) VALUES (?, ?)");
            $stmt->execute([$user_id, $target_id]);
            $action = 'followed';
        }

        // Get new follower count for target
        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM follows WHERE following_id = ?");
        $countStmt->execute([$target_id]);
        $follower_count = $countStmt->fetchColumn();

        echo json_encode(['success' => true, 'action' => $action, 'follower_count' => $follower_count]);
        exit();
    }
}
echo json_encode(['success' => false, 'message' => 'Invalid request']);
