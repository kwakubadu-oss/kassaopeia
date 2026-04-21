<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$success = '';
$error = '';

// Fetch current user data
$stmt = $pdo->prepare("SELECT fullname, username, email, custom_time_limit_seconds FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();
$current_limit = $user['custom_time_limit_seconds'] ?: 3600;

// Handle form submissions
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Profile update
    if (isset($_POST['action']) && $_POST['action'] === 'update_profile') {
        $fullname = trim($_POST['fullname']);
        $email = trim($_POST['email']);
        if (!empty($fullname) && !empty($email)) {
            $stmt = $pdo->prepare("UPDATE users SET fullname = ?, email = ? WHERE id = ?");
            $stmt->execute([$fullname, $email, $user_id]);
            $user['fullname'] = $fullname;
            $user['email'] = $email;
            $success = "Profile updated successfully.";
        } else {
            $error = "Name and email cannot be empty.";
        }
    }

    // Password update
    if (isset($_POST['action']) && $_POST['action'] === 'update_password') {
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];

        // Verify current password
        $stmt = $pdo->prepare("SELECT password_hash FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $pw = $stmt->fetch();

        if (!password_verify($current_password, $pw['password_hash'])) {
            $error = "Current password is incorrect.";
        } elseif (strlen($new_password) < 6) {
            $error = "New password must be at least 6 characters.";
        } elseif ($new_password !== $confirm_password) {
            $error = "New passwords do not match.";
        } else {
            $hashed = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
            $stmt->execute([$hashed, $user_id]);
            $success = "Password changed successfully.";
        }
    }

    // Time limit update
    if (isset($_POST['action']) && $_POST['action'] === 'update_time_limit') {
        $new_limit = (int)$_POST['time_limit'];
        if ($new_limit >= 600 && $new_limit <= 14400) {
            $stmt = $pdo->prepare("UPDATE users SET custom_time_limit_seconds = ? WHERE id = ?");
            $stmt->execute([$new_limit, $user_id]);
            $current_limit = $new_limit;
            $success = "Time limit updated successfully.";
        }
    }
}

function formatLimit($seconds) {
    $h = floor($seconds / 3600);
    $m = floor(($seconds % 3600) / 60);
    if ($h > 0 && $m > 0) return "{$h}h {$m}m";
    if ($h > 0) return "{$h}h";
    return "{$m}m";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings - Kassaopeia</title>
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
            <a href="metrics.php" class="nav-pill">Metrics</a>
        </div>
    </header>

    <div class="page-wrapper animate-fade-in">
        <div class="page-header">
            <h1>Settings</h1>
            <p>Manage your account, security, and digital wellbeing preferences.</p>
        </div>

        <?php if (!empty($success)): ?>
            <div class="success-msg"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>
        <?php if (!empty($error)): ?>
            <div class="error-msg"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <!-- Profile Section -->
        <div class="settings-section">
            <div class="settings-section-title">
                <svg viewBox="0 0 24 24"><path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/></svg>
                Profile Information
            </div>
            <p class="settings-section-desc">Update your name and email address. Your username cannot be changed.</p>
            
            <form action="settings.php" method="post">
                <input type="hidden" name="action" value="update_profile">
                <div class="settings-option" style="flex-direction: column; align-items: stretch; gap: 16px;">
                    <div class="form-group" style="margin-bottom: 0;">
                        <label>Full Name</label>
                        <input type="text" name="fullname" value="<?php echo htmlspecialchars($user['fullname']); ?>" required>
                    </div>
                    <div class="form-group" style="margin-bottom: 0;">
                        <label>Username</label>
                        <input type="text" value="@<?php echo htmlspecialchars($user['username']); ?>" disabled style="opacity: 0.6; cursor: not-allowed;">
                    </div>
                    <div class="form-group" style="margin-bottom: 0;">
                        <label>Email Address</label>
                        <input type="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                    </div>
                </div>
                <div style="margin-top: 20px;">
                    <button type="submit" class="btn" style="width: auto; padding: 10px 28px;">Save Profile</button>
                </div>
            </form>
        </div>

        <!-- Password Section -->
        <div class="settings-section">
            <div class="settings-section-title">
                <svg viewBox="0 0 24 24"><path d="M18 8h-1V6c0-2.76-2.24-5-5-5S7 3.24 7 6v2H6c-1.1 0-2 .9-2 2v10c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V10c0-1.1-.9-2-2-2zm-6 9c-1.1 0-2-.9-2-2s.9-2 2-2 2 .9 2 2-.9 2-2 2zm3.1-9H8.9V6c0-1.71 1.39-3.1 3.1-3.1 1.71 0 3.1 1.39 3.1 3.1v2z"/></svg>
                Security
            </div>
            <p class="settings-section-desc">Change your password. You'll need to enter your current password for verification.</p>
            
            <form action="settings.php" method="post">
                <input type="hidden" name="action" value="update_password">
                <div class="settings-option" style="flex-direction: column; align-items: stretch; gap: 16px;">
                    <div class="form-group" style="margin-bottom: 0;">
                        <label>Current Password</label>
                        <input type="password" name="current_password" required>
                    </div>
                    <div class="form-group" style="margin-bottom: 0;">
                        <label>New Password</label>
                        <input type="password" name="new_password" required>
                    </div>
                    <div class="form-group" style="margin-bottom: 0;">
                        <label>Confirm New Password</label>
                        <input type="password" name="confirm_password" required>
                    </div>
                </div>
                <div style="margin-top: 20px;">
                    <button type="submit" class="btn" style="width: auto; padding: 10px 28px;">Change Password</button>
                </div>
            </form>
        </div>

        <!-- Wellbeing Section -->
        <div class="settings-section">
            <div class="settings-section-title">
                <svg viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-1 15v-4H7l5-7v4h4l-5 7z"/></svg>
                Digital Wellbeing
            </div>
            <p class="settings-section-desc">Configure your enforced usage time limit. Once you reach this limit, Kassaopeia will lock you out for a mandatory 1-hour break to protect your wellbeing.</p>
            
            <form action="settings.php" method="post" id="wellbeing-form">
                <input type="hidden" name="action" value="update_time_limit">
                <input type="hidden" name="time_limit" id="time-limit-input" value="<?php echo $current_limit; ?>">

                <div class="settings-option">
                    <div class="settings-option-info">
                        <h4>Session Time Limit</h4>
                        <p>Slide to set how long you can use Kassaopeia before a mandatory break kicks in.</p>
                    </div>
                    <div style="display: flex; align-items: center; gap: 12px;">
                        <input type="range" id="time-slider" min="600" max="14400" step="300" value="<?php echo $current_limit; ?>">
                        <span class="range-value" id="range-display"><?php echo formatLimit($current_limit); ?></span>
                    </div>
                </div>

                <div class="settings-option">
                    <div class="settings-option-info">
                        <h4>Break Duration</h4>
                        <p>The mandatory cooldown period after reaching your session limit.</p>
                    </div>
                    <span class="badge badge-blue">1 hour (fixed)</span>
                </div>

                <div style="margin-top: 20px;">
                    <button type="submit" class="btn" style="width: auto; padding: 10px 28px;">Save Wellbeing Settings</button>
                </div>
            </form>
        </div>

        <!-- Danger Zone -->
        <div class="settings-section" style="border-color: #fee2e2;">
            <div class="settings-section-title" style="color: var(--danger-color);">
                <svg viewBox="0 0 24 24" style="fill: var(--danger-color);"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg>
                Danger Zone
            </div>
            <div class="settings-option">
                <div class="settings-option-info">
                    <h4>Sign Out</h4>
                    <p>End your current session and return to the login screen.</p>
                </div>
                <a href="logout.php" class="btn btn-secondary" style="width: auto; padding: 8px 20px; font-size: 0.85rem;">Sign Out</a>
            </div>
        </div>
    </div>

    <script>
        const slider = document.getElementById('time-slider');
        const display = document.getElementById('range-display');
        const hiddenInput = document.getElementById('time-limit-input');

        function formatLimit(seconds) {
            const h = Math.floor(seconds / 3600);
            const m = Math.floor((seconds % 3600) / 60);
            if (h > 0 && m > 0) return h + 'h ' + m + 'm';
            if (h > 0) return h + 'h';
            return m + 'm';
        }

        slider.addEventListener('input', function() {
            display.textContent = formatLimit(this.value);
            hiddenInput.value = this.value;
        });
    </script>
</body>
</html>
