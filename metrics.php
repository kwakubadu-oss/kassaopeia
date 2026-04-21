<?php
require_once 'auth.php'; // Enforces login & time limit properly

// Fetch full user metrics
$stmt = $pdo->prepare("SELECT fullname, username, created_at, usage_seconds, total_usage_time, lockout_count, custom_time_limit_seconds FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

// Computed metrics
$limit = $user['custom_time_limit_seconds'] ?: 3600;
$days_active = max(1, floor((time() - strtotime($user['created_at'])) / 86400));
$avg_daily_usage = $user['total_usage_time'] / $days_active;
$current_session_usage = $user['usage_seconds'];
$session_remaining = max(0, $limit - $current_session_usage);
$session_percent = min(100, ($current_session_usage / $limit) * 100);

// Post and like stats
$postCountStmt = $pdo->prepare("SELECT COUNT(*) FROM posts WHERE user_id = ?");
$postCountStmt->execute([$user_id]);
$post_count = $postCountStmt->fetchColumn();

$likesReceivedStmt = $pdo->prepare("SELECT COUNT(*) FROM likes l JOIN posts p ON l.post_id = p.id WHERE p.user_id = ?");
$likesReceivedStmt->execute([$user_id]);
$likes_received = $likesReceivedStmt->fetchColumn();

$likesGivenStmt = $pdo->prepare("SELECT COUNT(*) FROM likes WHERE user_id = ?");
$likesGivenStmt->execute([$user_id]);
$likes_given = $likesGivenStmt->fetchColumn();

$imagePostStmt = $pdo->prepare("SELECT COUNT(*) FROM posts WHERE user_id = ? AND image_path IS NOT NULL");
$imagePostStmt->execute([$user_id]);
$image_posts = $imagePostStmt->fetchColumn();

// Time saved (lockouts * 1hr break = time offline)
$time_saved = $user['lockout_count'] * 3600;

// Wellbeing score (lower usage + more breaks = better)
$wellbeing_score = 0;
if ($user['total_usage_time'] > 0) {
    $break_ratio = ($time_saved / max(1, $user['total_usage_time'] + $time_saved)) * 100;
    $wellbeing_score = min(100, round($break_ratio + ($user['lockout_count'] * 5)));
}

// Determine health label
if ($avg_daily_usage <= 1800) {
    $health_label = 'Excellent';
    $health_badge = 'badge-green';
} elseif ($avg_daily_usage <= 3600) {
    $health_label = 'Good';
    $health_badge = 'badge-blue';
} elseif ($avg_daily_usage <= 7200) {
    $health_label = 'Moderate';
    $health_badge = 'badge-amber';
} else {
    $health_label = 'High';
    $health_badge = 'badge-red';
}

function formatTime($seconds) {
    $seconds = max(0, (int)$seconds);
    if ($seconds < 60) return $seconds . " sec";
    $m = floor($seconds / 60);
    $h = floor($m / 60);
    $m = $m % 60;
    if ($h > 0) return "{$h}h {$m}m";
    return "{$m}m";
}

function getAvatar($name) {
    return 'https://ui-avatars.com/api/?name=' . urlencode($name) . '&background=random&color=fff&rounded=true&size=128';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Your Metrics - Kassaopeia</title>
    <link rel="stylesheet" href="index.css">
</head>
<body>
    <header>
        <a href="index.php" class="logo">
            <svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>
            Kassaopeia
        </a>
        <div class="nav-links">
            <a href="index.php" class="nav-pill">Feed</a>
            <a href="settings.php" class="nav-pill">Settings</a>
        </div>
    </header>

    <div class="page-wrapper animate-fade-in">
        <div class="page-header">
            <h1>Your Metrics</h1>
            <p>See how you're spending your time and engaging with the platform.</p>
        </div>

        <!-- Hero Card — Current Session -->
        <div class="metrics-hero">
            <h2>Current Session</h2>
            <div class="hero-value" id="session-timer"><?php echo formatTime($session_remaining); ?></div>
            <div class="hero-sub">remaining before mandatory break</div>
            <div class="progress-bar-bg" style="margin-top: 20px; background: rgba(255,255,255,0.2);">
                <div class="progress-bar-fill" style="width: <?php echo $session_percent; ?>%; background: #fff;"></div>
            </div>
        </div>

        <!-- Top-level Stats Grid -->
        <div class="metrics-grid">
            <div class="metric-card">
                <div class="metric-card-icon blue">
                    <svg viewBox="0 0 24 24"><path d="M11.99 2C6.47 2 2 6.48 2 12s4.47 10 9.99 10C17.52 22 22 17.52 22 12S17.52 2 11.99 2zM12 20c-4.42 0-8-3.58-8-8s3.58-8 8-8 8 3.58 8 8-3.58 8-8 8zm.5-13H11v6l5.25 3.15.75-1.23-4.5-2.67z"/></svg>
                </div>
                <div class="metric-value"><?php echo formatTime($user['total_usage_time']); ?></div>
                <div class="metric-label">All-Time Usage</div>
            </div>

            <div class="metric-card">
                <div class="metric-card-icon green">
                    <svg viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-1 15v-4H7l5-7v4h4l-5 7z"/></svg>
                </div>
                <div class="metric-value"><?php echo formatTime($avg_daily_usage); ?></div>
                <div class="metric-label">Avg Daily Usage</div>
            </div>

            <div class="metric-card">
                <div class="metric-card-icon red">
                    <svg viewBox="0 0 24 24"><path d="M12 21.638h-.014C9.461 19.437 1.371 13.298 1.371 7.218c0-3.328 2.672-6 6-6 2.062 0 3.96 1.05 5.093 2.766 1.134-1.716 3.03-2.766 5.094-2.766 3.328 0 6 2.672 6 6 0 6.08-8.09 12.219-10.617 14.42z"/></svg>
                </div>
                <div class="metric-value"><?php echo $likes_received; ?></div>
                <div class="metric-label">Likes Received</div>
            </div>

            <div class="metric-card">
                <div class="metric-card-icon amber">
                    <svg viewBox="0 0 24 24"><path d="M20 2H4c-1.1 0-2 .9-2 2v18l4-4h14c1.1 0 2-.9 2-2V4c0-1.1-.9-2-2-2zm0 14H6l-2 2V4h16v12z"/></svg>
                </div>
                <div class="metric-value"><?php echo $post_count; ?></div>
                <div class="metric-label">Posts Created</div>
            </div>
        </div>

        <!-- Digital Wellbeing Detail -->
        <div class="metric-detail-card">
            <h3>Digital Wellbeing Summary</h3>
            <div class="detail-row">
                <span class="label">Health Rating</span>
                <span class="badge <?php echo $health_badge; ?>"><?php echo $health_label; ?></span>
            </div>
            <div class="detail-row">
                <span class="label">Forced Timeouts Taken</span>
                <span class="value"><?php echo $user['lockout_count']; ?></span>
            </div>
            <div class="detail-row">
                <span class="label">Time Saved (Breaks)</span>
                <span class="value"><?php echo formatTime($time_saved); ?></span>
            </div>
            <div class="detail-row">
                <span class="label">Current Time Limit</span>
                <span class="value"><?php echo formatTime($limit); ?></span>
            </div>
            <div class="detail-row">
                <span class="label">Wellbeing Score</span>
                <div style="display: flex; align-items: center; gap: 10px;">
                    <span class="value"><?php echo $wellbeing_score; ?>%</span>
                </div>
            </div>
            <div class="progress-bar-bg">
                <div class="progress-bar-fill" style="width: <?php echo $wellbeing_score; ?>%; background: var(--success-color);"></div>
            </div>
        </div>

        <!-- Engagement Detail -->
        <div class="metric-detail-card">
            <h3>Engagement Breakdown</h3>
            <div class="detail-row">
                <span class="label">Posts Created</span>
                <span class="value"><?php echo $post_count; ?></span>
            </div>
            <div class="detail-row">
                <span class="label">Posts with Images</span>
                <span class="value"><?php echo $image_posts; ?></span>
            </div>
            <div class="detail-row">
                <span class="label">Likes Given</span>
                <span class="value"><?php echo $likes_given; ?></span>
            </div>
            <div class="detail-row">
                <span class="label">Likes Received</span>
                <span class="value"><?php echo $likes_received; ?></span>
            </div>
            <div class="detail-row">
                <span class="label">Member Since</span>
                <span class="value"><?php echo date("M j, Y", strtotime($user['created_at'])); ?></span>
            </div>
            <div class="detail-row">
                <span class="label">Days Active</span>
                <span class="value"><?php echo $days_active; ?> day<?php echo $days_active > 1 ? 's' : ''; ?></span>
            </div>
        </div>
    </div>

    <script>
        // Live session countdown
        let remaining = <?php echo $session_remaining; ?>;
        const timerEl = document.getElementById('session-timer');

        setInterval(() => {
            if (remaining > 0) {
                remaining--;
                const h = Math.floor(remaining / 3600);
                const m = Math.floor((remaining % 3600) / 60);
                const s = remaining % 60;
                if (h > 0) {
                    timerEl.textContent = h + 'h ' + m + 'm';
                } else if (m > 0) {
                    timerEl.textContent = m + 'm';
                } else {
                    timerEl.textContent = s + ' sec';
                }
            } else {
                window.location.reload();
            }
        }, 1000);
    </script>
</body>
</html>
