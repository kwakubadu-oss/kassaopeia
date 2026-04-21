<?php
require_once 'auth.php';

// Search query
$search = isset($_GET['q']) ? trim($_GET['q']) : '';

// Fetch all users except current user
if (!empty($search)) {
    $stmt = $pdo->prepare("
        SELECT u.id, u.fullname, u.username, u.locked_until, u.created_at,
               (SELECT COUNT(*) FROM follows WHERE following_id = u.id) as follower_count,
               (SELECT COUNT(*) FROM posts WHERE user_id = u.id) as post_count,
               (SELECT COUNT(*) FROM follows WHERE follower_id = ? AND following_id = u.id) as is_following
        FROM users u
        WHERE u.id != ? AND (u.fullname LIKE ? OR u.username LIKE ?)
        ORDER BY follower_count DESC
    ");
    $like = "%{$search}%";
    $stmt->execute([$user_id, $user_id, $like, $like]);
} else {
    $stmt = $pdo->prepare("
        SELECT u.id, u.fullname, u.username, u.locked_until, u.created_at,
               (SELECT COUNT(*) FROM follows WHERE following_id = u.id) as follower_count,
               (SELECT COUNT(*) FROM posts WHERE user_id = u.id) as post_count,
               (SELECT COUNT(*) FROM follows WHERE follower_id = ? AND following_id = u.id) as is_following
        FROM users u
        WHERE u.id != ?
        ORDER BY u.created_at DESC
    ");
    $stmt->execute([$user_id, $user_id]);
}
$users = $stmt->fetchAll();

function getAvatar($name) {
    return 'https://ui-avatars.com/api/?name=' . urlencode($name) . '&background=random&color=fff&rounded=true&size=128';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Discover People - Kassaopeia</title>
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
            <h1>Discover People</h1>
            <p>Find and follow other users on Kassaopeia.</p>
        </div>

        <!-- Search -->
        <div style="margin-bottom: 24px;">
            <form action="discover.php" method="get" style="position: relative;">
                <input type="text" name="q" placeholder="Search by name or username..." value="<?php echo htmlspecialchars($search); ?>" style="padding-left: 44px;">
                <svg viewBox="0 0 24 24" style="position: absolute; left: 14px; top: 50%; transform: translateY(-50%); width: 18px; height: 18px; fill: var(--text-secondary);"><path d="M15.5 14h-.79l-.28-.27C15.41 12.59 16 11.11 16 9.5 16 5.91 13.09 3 9.5 3S3 5.91 3 9.5 5.91 16 9.5 16c1.61 0 3.09-.59 4.23-1.57l.27.28v.79l5 4.99L20.49 19l-4.99-5zm-6 0C7.01 14 5 11.99 5 9.5S7.01 5 9.5 5 14 7.01 14 9.5 11.99 14 9.5 14z"/></svg>
            </form>
        </div>

        <!-- Users List -->
        <?php if (count($users) == 0): ?>
            <div class="metric-detail-card" style="text-align: center; padding: 40px;">
                <p style="color: var(--text-secondary);">
                    <?php echo !empty($search) ? 'No users found matching "' . htmlspecialchars($search) . '".' : 'No other users have joined yet.'; ?>
                </p>
            </div>
        <?php else: ?>
            <div class="discover-list">
                <?php foreach ($users as $u): ?>
                    <?php $is_timed_out = ($u['locked_until'] > time()); ?>
                    <div class="discover-card">
                        <a href="profile.php?u=<?php echo urlencode($u['username']); ?>" class="discover-card-link">
                            <img src="<?php echo getAvatar($u['fullname']); ?>" alt="Avatar" class="discover-avatar">
                            <div class="discover-info">
                                <div class="discover-name-row">
                                    <span class="discover-name"><?php echo htmlspecialchars($u['fullname']); ?></span>
                                    <?php if ($is_timed_out): ?>
                                        <span class="status-dot offline" title="Timed out"></span>
                                    <?php else: ?>
                                        <span class="status-dot online" title="Online"></span>
                                    <?php endif; ?>
                                </div>
                                <span class="discover-username">@<?php echo htmlspecialchars($u['username']); ?></span>
                                <div class="discover-meta">
                                    <span><?php echo $u['post_count']; ?> posts</span>
                                    <span>·</span>
                                    <span class="follower-count-<?php echo $u['id']; ?>"><?php echo $u['follower_count']; ?></span> followers
                                </div>
                            </div>
                        </a>
                        <button class="btn follow-toggle-btn <?php echo $u['is_following'] ? 'following' : ''; ?>" data-id="<?php echo $u['id']; ?>" style="width: auto; padding: 8px 20px; font-size: 0.85rem;">
                            <?php echo $u['is_following'] ? 'Following' : 'Follow'; ?>
                        </button>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <script>
        document.querySelectorAll('.follow-toggle-btn').forEach(btn => {
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                const targetId = this.getAttribute('data-id');
                fetch('toggle_follow.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ user_id: parseInt(targetId) })
                })
                .then(r => r.json())
                .then(data => {
                    if (data.success) {
                        const countEl = document.querySelector('.follower-count-' + targetId);
                        if (countEl) countEl.textContent = data.follower_count;
                        if (data.action === 'followed') {
                            this.textContent = 'Following';
                            this.classList.add('following');
                        } else {
                            this.textContent = 'Follow';
                            this.classList.remove('following');
                        }
                    }
                });
            });
        });
    </script>
</body>
</html>
