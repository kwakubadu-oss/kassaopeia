<?php
require_once 'auth.php'; // Enforces login
header('Content-Type: application/json');

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $data = json_decode(file_get_contents('php://input'), true);
    $post_id = intval($data['post_id'] ?? 0);

    if ($post_id > 0) {
        // Check if already liked
        $stmt = $pdo->prepare("SELECT id FROM likes WHERE user_id = ? AND post_id = ?");
        $stmt->execute([$user_id, $post_id]);
        $existing = $stmt->fetch();

        if ($existing) {
            // Unlike
            $stmt = $pdo->prepare("DELETE FROM likes WHERE user_id = ? AND post_id = ?");
            $stmt->execute([$user_id, $post_id]);
            $action = 'unliked';
        } else {
            // Like
            $stmt = $pdo->prepare("INSERT INTO likes (user_id, post_id) VALUES (?, ?)");
            $stmt->execute([$user_id, $post_id]);
            $action = 'liked';
        }

        // Get new like count
        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM likes WHERE post_id = ?");
        $countStmt->execute([$post_id]);
        $like_count = $countStmt->fetchColumn();

        echo json_encode(['success' => true, 'action' => $action, 'like_count' => $like_count]);
        exit();
    }
}
echo json_encode(['success' => false, 'message' => 'Invalid request']);
