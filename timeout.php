<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT locked_until FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

$current_time = time();

// If not locked, go back to index
if (!$user || $user['locked_until'] <= $current_time) {
    header("Location: index.php");
    exit();
}

$remaining_seconds = $user['locked_until'] - $current_time;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Digital Wellbeing Timeout - Kassaopeia</title>
    <link rel="stylesheet" href="index.css">
    <style>
        body {
            background: var(--bg-color);
        }
    </style>
</head>
<body>
    <div class="timeout-wrapper">
        <div class="timeout-card">
            <h1 class="text-gradient">Time to Disconnect</h1>
            <p style="color: var(--text-secondary); margin-bottom: 20px;">
                You've reached your 1-hour active usage limit. For your digital wellbeing, Kassaopeia enforces a mandatory 1-hour break.
            </p>
            
            <div class="countdown" id="countdown">
                <?php echo gmdate("i:s", $remaining_seconds); ?>
            </div>
            
            <p style="color: var(--text-secondary); font-size: 0.9rem; margin-bottom: 30px;">
                Take a walk, read a book, or chat with a friend offline. We'll be here when you get back.
            </p>

            <a href="logout.php" class="btn btn-secondary">Sign Out</a>
        </div>
    </div>

    <script>
        let timeLeft = <?php echo $remaining_seconds; ?>;
        const countdownEl = document.getElementById('countdown');

        const interval = setInterval(() => {
            timeLeft--;
            if (timeLeft <= 0) {
                clearInterval(interval);
                window.location.href = 'index.php'; // Will redirect appropriately
            } else {
                let m = Math.floor(timeLeft / 60);
                let s = timeLeft % 60;
                countdownEl.innerText = (m < 10 ? '0'+m : m) + ':' + (s < 10 ? '0'+s : s);
            }
        }, 1000);
    </script>
</body>
</html>
