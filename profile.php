<?php
require_once 'auth.php';

// Get profile user
$profile_username = isset($_GET['u']) ? trim($_GET['u']) : '';
if (empty($profile_username)) {
    // Default to current user
    $profile_user_id = $user_id;
} else {
    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
    $stmt->execute([$profile_username]);
    $row = $stmt->fetch();
    if (!$row) {
        header("Location: index.php");
        exit();
    }
    $profile_user_id = $row['id'];
}

// Fetch profile user data
$stmt = $pdo->prepare("SELECT id, fullname, username, email, created_at, usage_seconds, locked_until, custom_time_limit_seconds, total_usage_time, lockout_count FROM users WHERE id = ?");
$stmt->execute([$profile_user_id]);
$profile = $stmt->fetch();

$is_own_profile = ($profile_user_id === $user_id);

// Timeout status
$is_timed_out = ($profile['locked_until'] > time());

// Follower / following counts
$followerStmt = $pdo->prepare("SELECT COUNT(*) FROM follows WHERE following_id = ?");
$followerStmt->execute([$profile_user_id]);
$follower_count = $followerStmt->fetchColumn();

$followingStmt = $pdo->prepare("SELECT COUNT(*) FROM follows WHERE follower_id = ?");
$followingStmt->execute([$profile_user_id]);
$following_count = $followingStmt->fetchColumn();

// Am I following this user?
$amFollowing = false;
if (!$is_own_profile) {
    $stmt = $pdo->prepare("SELECT id FROM follows WHERE follower_id = ? AND following_id = ?");
    $stmt->execute([$user_id, $profile_user_id]);
    $amFollowing = (bool)$stmt->fetch();
}

// Post count
$postCountStmt = $pdo->prepare("SELECT COUNT(*) FROM posts WHERE user_id = ?");
$postCountStmt->execute([$profile_user_id]);
$post_count = $postCountStmt->fetchColumn();

// Likes received
$likesStmt = $pdo->prepare("SELECT COUNT(*) FROM likes l JOIN posts p ON l.post_id = p.id WHERE p.user_id = ?");
$likesStmt->execute([$profile_user_id]);
$likes_received = $likesStmt->fetchColumn();

// Fetch user's posts
$postsStmt = $pdo->prepare("
    SELECT p.id, p.title, p.content, p.image_path, p.created_at, u.fullname, u.username,
           (SELECT COUNT(*) FROM likes WHERE likes.post_id = p.id) as like_count,
           (SELECT COUNT(*) FROM likes WHERE likes.post_id = p.id AND likes.user_id = ?) as user_liked
    FROM posts p
    JOIN users u ON p.user_id = u.id
    WHERE p.user_id = ?
    ORDER BY p.created_at DESC
");
$postsStmt->execute([$user_id, $profile_user_id]);
$posts = $postsStmt->fetchAll();

// Member since
$member_since = date("M j, Y", strtotime($profile['created_at']));

function getAvatar($name) {
    return 'https://ui-avatars.com/api/?name=' . urlencode($name) . '&background=random&color=fff&rounded=true&size=128';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($profile['fullname']); ?> - Kassaopeia</title>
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
            <a href="discover.php" class="nav-pill">Discover</a>
        </div>
    </header>

    <div class="page-wrapper animate-fade-in">
        <!-- Profile Header -->
        <div class="profile-header">
            <div class="profile-avatar-row">
                <img src="<?php echo getAvatar($profile['fullname']); ?>" alt="Avatar" class="profile-avatar">
                <div class="profile-info">
                    <div class="profile-name-row">
                        <h1 class="profile-name"><?php echo htmlspecialchars($profile['fullname']); ?></h1>
                        <?php if ($is_timed_out): ?>
                            <span class="badge badge-red">Timed Out</span>
                        <?php else: ?>
                            <span class="badge badge-green">Online</span>
                        <?php endif; ?>
                    </div>
                    <span class="profile-username">@<?php echo htmlspecialchars($profile['username']); ?></span>
                    <span class="profile-joined">
                        <svg viewBox="0 0 24 24" style="width:14px;height:14px;fill:var(--text-secondary);vertical-align:-2px;"><path d="M19 4h-1V2h-2v2H8V2H6v2H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2zm0 16H5V10h14v10zm0-12H5V6h14v2z"/></svg>
                        Joined <?php echo $member_since; ?>
                    </span>
                </div>
            </div>

            <div class="profile-stats">
                <div class="profile-stat">
                    <span class="profile-stat-value"><?php echo $post_count; ?></span>
                    <span class="profile-stat-label">Posts</span>
                </div>
                <div class="profile-stat">
                    <span class="profile-stat-value" id="follower-count"><?php echo $follower_count; ?></span>
                    <span class="profile-stat-label">Followers</span>
                </div>
                <div class="profile-stat">
                    <span class="profile-stat-value"><?php echo $following_count; ?></span>
                    <span class="profile-stat-label">Following</span>
                </div>
                <div class="profile-stat">
                    <span class="profile-stat-value"><?php echo $likes_received; ?></span>
                    <span class="profile-stat-label">Likes</span>
                </div>
            </div>

            <?php if (!$is_own_profile): ?>
                <button class="btn follow-btn <?php echo $amFollowing ? 'following' : ''; ?>" id="follow-btn" data-id="<?php echo $profile_user_id; ?>" style="width: auto; padding: 10px 32px; margin-top: 16px;">
                    <?php echo $amFollowing ? 'Following' : 'Follow'; ?>
                </button>
            <?php else: ?>
                <a href="settings.php" class="btn btn-secondary" style="width: auto; padding: 10px 32px; margin-top: 16px;">Edit Profile</a>
            <?php endif; ?>
        </div>

        <!-- User's Posts -->
        <div style="margin-top: 24px;">
            <h3 style="font-size: 1.1rem; margin-bottom: 16px;">Posts</h3>
            
            <?php if (count($posts) == 0): ?>
                <div class="metric-detail-card" style="text-align: center; padding: 40px;">
                    <p style="color: var(--text-secondary);">No posts yet.</p>
                </div>
            <?php else: ?>
                <?php foreach ($posts as $post): ?>
                    <div class="post" style="border: 1px solid var(--border-color); border-radius: 16px; margin-bottom: 12px;">
                        <div class="post-header">
                            <img src="<?php echo getAvatar($post['fullname']); ?>" alt="Avatar" class="avatar">
                            <div class="post-author-info">
                                <div class="post-author-row">
                                    <span class="post-author"><?php echo htmlspecialchars($post['fullname']); ?></span>
                                    <span class="post-username">@<?php echo htmlspecialchars($post['username']); ?></span>
                                    <span class="post-time"><?php echo date("M j", strtotime($post['created_at'])); ?></span>
                                </div>
                            </div>
                        </div>
                        <h3 class="post-title"><?php echo htmlspecialchars($post['title']); ?></h3>
                        <div class="post-content">
                            <?php echo nl2br(htmlspecialchars($post['content'])); ?>
                        </div>
                        <?php if (!empty($post['image_path'])): ?>
                            <div class="post-image">
                                <img src="<?php echo htmlspecialchars($post['image_path']); ?>" alt="Post Image">
                            </div>
                        <?php endif; ?>
                        <div class="post-actions">
                            <button class="action-btn like-btn <?php echo $post['user_liked'] ? 'liked' : ''; ?>" data-id="<?php echo $post['id']; ?>">
                                <svg viewBox="0 0 24 24"><path d="M12 21.638h-.014C9.461 19.437 1.371 13.298 1.371 7.218c0-3.328 2.672-6 6-6 2.062 0 3.96 1.05 5.093 2.766 1.134-1.716 3.03-2.766 5.094-2.766 3.328 0 6 2.672 6 6 0 6.08-8.09 12.219-10.617 14.42z" fill="currentColor"></path></svg>
                                <span class="like-count"><?php echo $post['like_count']; ?></span>
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Follow button
        const followBtn = document.getElementById('follow-btn');
        if (followBtn) {
            followBtn.addEventListener('click', function() {
                const targetId = this.getAttribute('data-id');
                fetch('toggle_follow.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ user_id: parseInt(targetId) })
                })
                .then(r => r.json())
                .then(data => {
                    if (data.success) {
                        document.getElementById('follower-count').textContent = data.follower_count;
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
        }

        // Like buttons
        document.querySelectorAll('.like-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const postId = this.getAttribute('data-id');
                const countSpan = this.querySelector('.like-count');
                fetch('toggle_like.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ post_id: postId })
                })
                .then(r => r.json())
                .then(data => {
                    if (data.success) {
                        countSpan.textContent = data.like_count;
                        if (data.action === 'liked') this.classList.add('liked');
                        else this.classList.remove('liked');
                    }
                });
            });
        });
    </script>
</body>
</html>
