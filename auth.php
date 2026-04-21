<?php
// auth.php
session_start();
require_once 'config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$current_time = time();

// Fetch user data
$stmt = $pdo->prepare("SELECT last_activity_at, usage_seconds, locked_until, custom_time_limit_seconds, total_usage_time, lockout_count FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if (!$user) {
    session_destroy();
    header('Location: login.php');
    exit();
}

// 1. Check if user is currently locked out
if ($user['locked_until'] > $current_time) {
    header('Location: timeout.php');
    exit();
}

// 2. If locked_until is passed, reset usage_seconds and locked_until ONLY IF it was previously locked.
if ($user['locked_until'] > 0 && $current_time >= $user['locked_until']) {
    $stmt = $pdo->prepare("UPDATE users SET usage_seconds = 0, locked_until = 0, last_activity_at = CURRENT_TIMESTAMP WHERE id = ?");
    $stmt->execute([$user_id]);
    $user['usage_seconds'] = 0;
    $user['last_activity_at'] = date('Y-m-d H:i:s');
}

// 3. Calculate time elapsed since last activity
$last_activity_timestamp = strtotime($user['last_activity_at']);
$elapsed_seconds = $current_time - $last_activity_timestamp;

// Prevent enormous jumps if user was offline or session expired
// If inactive for more than 5 minutes (300s), stop counting that gap as continuous active usage.
if ($elapsed_seconds > 300) {
    $elapsed_seconds = 0; 
} else if ($elapsed_seconds < 0) {
    $elapsed_seconds = 0;
}

$new_usage_seconds = $user['usage_seconds'] + $elapsed_seconds;
$new_total_usage_time = $user['total_usage_time'] + $elapsed_seconds;

// 4. Update usage, total usage, and last activity
$stmt = $pdo->prepare("UPDATE users SET usage_seconds = ?, total_usage_time = ?, last_activity_at = CURRENT_TIMESTAMP WHERE id = ?");
$stmt->execute([$new_usage_seconds, $new_total_usage_time, $user_id]);

// 5. Check if they touched the custom limit (default 3600 seconds)
$limit = $user['custom_time_limit_seconds'] ? $user['custom_time_limit_seconds'] : 3600;

if ($new_usage_seconds >= $limit) {
    // Lock them out for 1 hour
    $lock_time = $current_time + 3600;
    $new_lockout_count = $user['lockout_count'] + 1;
    $stmt = $pdo->prepare("UPDATE users SET locked_until = ?, lockout_count = ? WHERE id = ?");
    $stmt->execute([$lock_time, $new_lockout_count, $user_id]);
    header('Location: timeout.php');
    exit();
}
?>
