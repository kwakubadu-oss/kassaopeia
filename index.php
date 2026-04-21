<?php
require_once 'auth.php'; 

// Fetch user data for UI
$stmt = $pdo->prepare("SELECT fullname, username, usage_seconds, custom_time_limit_seconds FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$currentUser = $stmt->fetch();

// Calculate remaining seconds out of custom limit
$limit = $currentUser['custom_time_limit_seconds'] ? $currentUser['custom_time_limit_seconds'] : 3600;
$usage_seconds = $currentUser['usage_seconds'];
if ($usage_seconds > $limit) $usage_seconds = $limit;
$remaining_seconds = $limit - $usage_seconds;
$usage_percentage = ($usage_seconds / $limit) * 100;

// Fetch posts with like count and whether current user liked it
$postsStmt = $pdo->query("
    SELECT p.id, p.title, p.content, p.image_path, p.created_at, u.fullname, u.username,
           (SELECT COUNT(*) FROM likes WHERE likes.post_id = p.id) as like_count,
           (SELECT COUNT(*) FROM likes WHERE likes.post_id = p.id AND likes.user_id = $user_id) as user_liked
    FROM posts p 
    JOIN users u ON p.user_id = u.id 
    ORDER BY p.created_at DESC
");
$posts = $postsStmt->fetchAll();

// Fetch suggested users for sidebar (not current user, not already followed)
$sidebarStmt = $pdo->prepare("
    SELECT u.id, u.fullname, u.username, u.locked_until,
           (SELECT COUNT(*) FROM follows WHERE following_id = u.id) as follower_count,
           (SELECT COUNT(*) FROM follows WHERE follower_id = ? AND following_id = u.id) as is_following
    FROM users u
    WHERE u.id != ?
    ORDER BY u.created_at DESC
    LIMIT 5
");
$sidebarStmt->execute([$user_id, $user_id]);
$sidebarUsers = $sidebarStmt->fetchAll();

// Function to generate avatar URL
function getAvatar($name) {
    return 'https://ui-avatars.com/api/?name=' . urlencode($name) . '&background=random&color=fff&rounded=true&size=128';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Feed - Kassaopeia</title>
    <link rel="stylesheet" href="index.css">
</head>
<body>
    <header>
        <a href="index.php" class="logo">
            <svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>
            Kassaopeia
        </a>
        <div class="nav-links">
            <a href="discover.php" class="nav-pill">Discover</a>
            <a href="metrics.php" class="nav-pill">Metrics</a>
            <a href="profile.php" class="nav-pill">Profile</a>
        </div>
    </header>

    <div class="feed-layout">
    <div class="container animate-fade-in">
        <!-- Wellbeing Strip -->
        <div class="wellbeing-strip">
            <div class="timer-info">
                <div class="timer-icon">
                    <svg viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-1 15v-4H7l5-7v4h4l-5 7z"/></svg>
                </div>
                <span class="timer-label">Session</span>
                <span class="timer-value" id="timer-text"><?php echo floor($remaining_seconds / 60); ?>m left</span>
            </div>
            <div class="timer-bar-container">
                <div class="timer-bar" id="timer-bar" style="width: <?php echo $usage_percentage; ?>%;"></div>
            </div>
        </div>
        <!-- Create Post -->
        <div class="compose-box">
            <img src="<?php echo getAvatar($currentUser['fullname']); ?>" alt="Avatar" class="avatar">
            <div class="compose-content">
                <form action="create_post.php" method="post" enctype="multipart/form-data">
                    <input type="text" name="title" placeholder="Give your thoughts a title..." required style="background:transparent; border: none; font-size: 1.1rem; padding: 4px 0; margin-bottom: 4px; box-shadow: none; font-weight: 600;">
                    <textarea name="content" rows="3" class="compose-textarea" placeholder="What is happening?!" required></textarea>
                    
                    <div id="image-preview-container" style="display: none; margin-bottom: 10px; position: relative;">
                        <img id="image-preview" src="#" alt="Preview" style="max-width: 100%; border-radius: 12px; border: 1px solid var(--border-color);">
                        <button type="button" id="remove-image" style="position: absolute; top: 8px; right: 8px; background: rgba(0,0,0,0.6); color: white; border: none; border-radius: 50%; width: 28px; height: 28px; cursor: pointer; font-weight: bold;">✕</button>
                    </div>

                    <div class="compose-actions">
                        <div class="file-input-wrapper">
                            <div class="file-icon-btn">
                                <!-- Image SVG Icon -->
                                <svg viewBox="0 0 24 24"><path d="M19.75 2H4.25C3.01 2 2 3.01 2 4.25v15.5C2 20.99 3.01 22 4.25 22h15.5c1.24 0 2.25-1.01 2.25-2.25V4.25C22 3.01 20.99 2 19.75 2zM4.25 3.5h15.5c.413 0 .75.337.75.75v9.676l-3.858-3.858c-.14-.14-.33-.22-.53-.22h-.003c-.2 0-.393.08-.532.224l-4.317 4.384-1.813-1.806c-.14-.14-.33-.22-.53-.22-.193-.003-.388.08-.53.22L3.5 17.56V4.25c0-.413.337-.75.75-.75zm-.744 16.28l5.418-5.534 6.282 6.254H4.25c-.402 0-.727-.322-.744-.72zm16.244.72h-2.42l-5.007-4.987 3.792-3.85 4.385 4.384v3.703c0 .413-.337.75-.75.75z"></path><circle cx="8.868" cy="8.309" r="1.542"></circle></svg>
                            </div>
                            <input type="file" name="image" id="image-upload" accept="image/*">
                        </div>
                        <button type="submit" class="btn" style="width: auto; padding: 8px 24px; font-size: 0.95rem;">Post</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Feed -->
        <div class="feed">
            <?php if (count($posts) == 0): ?>
                <div class="text-center" style="padding: 60px 20px;">
                    <h3 style="color: var(--text-primary); font-size: 1.5rem; margin-bottom: 8px;">Welcome to your timeline</h3>
                    <p style="color: var(--text-secondary); font-size: 0.95rem;">When you post, it'll show up here.</p>
                </div>
            <?php else: ?>
                <?php foreach ($posts as $post): ?>
                    <div class="post">
                        <div class="post-header">
                            <a href="profile.php?u=<?php echo urlencode($post['username']); ?>">
                                <img src="<?php echo getAvatar($post['fullname']); ?>" alt="Avatar" class="avatar">
                            </a>
                            <div class="post-author-info">
                                <div class="post-author-row">
                                    <a href="profile.php?u=<?php echo urlencode($post['username']); ?>" style="text-decoration:none;"><span class="post-author"><?php echo htmlspecialchars($post['fullname']); ?></span></a>
                                    <a href="profile.php?u=<?php echo urlencode($post['username']); ?>" style="text-decoration:none;"><span class="post-username">@<?php echo htmlspecialchars($post['username']); ?></span></a>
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
                                <svg viewBox="0 0 24 24">
                                    <path d="M12 21.638h-.014C9.461 19.437 1.371 13.298 1.371 7.218c0-3.328 2.672-6 6-6 2.062 0 3.96 1.05 5.093 2.766 1.134-1.716 3.03-2.766 5.094-2.766 3.328 0 6 2.672 6 6 0 6.08-8.09 12.219-10.617 14.42z" fill="currentColor"></path>
                                </svg>
                                <span class="like-count"><?php echo $post['like_count']; ?></span>
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Sidebar -->
    <aside class="sidebar">
        <div class="sidebar-card">
            <h3 class="sidebar-title">Who to follow</h3>
            <?php if (count($sidebarUsers) == 0): ?>
                <p style="color: var(--text-secondary); font-size: 0.88rem; padding: 12px 0;">No users to suggest yet.</p>
            <?php else: ?>
                <?php foreach ($sidebarUsers as $su): ?>
                    <?php $su_timed_out = ($su['locked_until'] > time()); ?>
                    <div class="sidebar-user">
                        <a href="profile.php?u=<?php echo urlencode($su['username']); ?>" class="sidebar-user-link">
                            <img src="<?php echo getAvatar($su['fullname']); ?>" alt="Avatar" class="sidebar-avatar">
                            <div class="sidebar-user-info">
                                <div class="sidebar-user-name">
                                    <?php echo htmlspecialchars($su['fullname']); ?>
                                    <?php if ($su_timed_out): ?>
                                        <span class="status-dot offline" title="Timed out"></span>
                                    <?php else: ?>
                                        <span class="status-dot online" title="Online"></span>
                                    <?php endif; ?>
                                </div>
                                <span class="sidebar-user-handle">@<?php echo htmlspecialchars($su['username']); ?></span>
                            </div>
                        </a>
                        <button class="btn sidebar-follow-btn <?php echo $su['is_following'] ? 'following' : ''; ?>" data-id="<?php echo $su['id']; ?>">
                            <?php echo $su['is_following'] ? 'Following' : 'Follow'; ?>
                        </button>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
            <a href="discover.php" style="display:block; padding-top: 16px; font-size: 0.9rem;">Show more</a>
        </div>

        <div class="sidebar-card sidebar-footer">
            <p>Kassaopeia &copy; <?php echo date('Y'); ?></p>
            <p>Promoting digital wellbeing</p>
        </div>
    </aside>
    </div><!-- end .feed-layout -->

    <!-- Live Timer Updater & UI Scripts -->
    <script>
        // Timer Logic
        let remainingSeconds = <?php echo $remaining_seconds; ?>;
        let timeLimit = <?php echo $limit; ?>;
        
        setInterval(() => {
            if (remainingSeconds > 0) {
                remainingSeconds--;
                let m = Math.floor(remainingSeconds / 60);
                document.getElementById('timer-text').innerText = m + 'm left';
                
                let usagePercentage = ((timeLimit - remainingSeconds) / timeLimit) * 100;
                let bar = document.getElementById('timer-bar');
                bar.style.width = usagePercentage + '%';
                
                if (remainingSeconds < 300) {
                    bar.style.backgroundColor = 'var(--danger-color)';
                } else if (remainingSeconds < (timeLimit * 0.33)) {
                    bar.style.backgroundColor = 'var(--success-color)';
                }
            } else {
                window.location.reload(); 
            }
        }, 1000);

        // Image Preview Logic
        const imageUpload = document.getElementById('image-upload');
        const imagePreview = document.getElementById('image-preview');
        const previewContainer = document.getElementById('image-preview-container');
        const removeImageBtn = document.getElementById('remove-image');

        imageUpload.addEventListener('change', function(e) {
            if (this.files && this.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    imagePreview.src = e.target.result;
                    previewContainer.style.display = 'block';
                }
                reader.readAsDataURL(this.files[0]);
            }
        });

        removeImageBtn.addEventListener('click', function() {
            imageUpload.value = '';
            previewContainer.style.display = 'none';
            imagePreview.src = '#';
        });

        // Like Button Logic (AJAX)
        document.querySelectorAll('.like-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const postId = this.getAttribute('data-id');
                const countSpan = this.querySelector('.like-count');
                
                fetch('toggle_like.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({ post_id: postId })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        countSpan.textContent = data.like_count;
                        if (data.action === 'liked') {
                            this.classList.add('liked');
                        } else {
                            this.classList.remove('liked');
                        }
                    }
                })
                .catch(error => console.error('Error:', error));
            });
        });

        // Sidebar Follow Button Logic (AJAX)
        document.querySelectorAll('.sidebar-follow-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const targetId = this.getAttribute('data-id');
                fetch('toggle_follow.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ user_id: parseInt(targetId) })
                })
                .then(r => r.json())
                .then(data => {
                    if (data.success) {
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
