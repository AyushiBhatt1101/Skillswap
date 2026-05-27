<?php
session_start();
include_once "config/Database.php";
include_once "classes/Notification.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: login.html");
    exit;
}

$current_user_id = $_SESSION['user_id'];

// Initialize database connection
$db = new Database();
$notif_manager = new Notification($db);

// Mark all notifications as read
if (isset($_GET['mark_all_read'])) {
    $notif_manager->markAllAsRead($current_user_id);
    header("Location: notifications.php");
    exit;
}

// Mark a specific notification as read
if (isset($_GET['mark_read'])) {
    $notification_id = intval($_GET['mark_read']);
    $notif_manager->markAsRead($notification_id, $current_user_id);
    header("Location: notifications.php");
    exit;
}

// Delete a specific notification
if (isset($_GET['delete'])) {
    $notification_id = intval($_GET['delete']);
    $notif_manager->deleteNotification($notification_id, $current_user_id);
    header("Location: notifications.php");
    exit;
}

// Load all user notifications
$notif_manager = new Notification($db);
$user_notifications = $notif_manager->getNotifications($current_user_id, false, 50);
$unread_notification_count = $notif_manager->getUnreadCount($current_user_id);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications — SkillSwap</title>
    <link rel="stylesheet" href="style.css">
    <script src="theme.js"></script>
    <style>
        .notification-item {
            padding: 20px;
            background: var(--card-bg);
            border-left: 4px solid var(--primary);
            border-radius: 6px;
            margin-bottom: 15px;
            transition: all 0.3s;
        }
        .notification-item:hover {
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }
        .notification-item.unread {
            background: rgba(0, 123, 255, 0.05);
            border-left-color: var(--primary);
        }
        .notification-item.read {
            opacity: 0.7;
        }
        .notification-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 10px;
        }
        .notification-title {
            font-weight: 600;
            font-size: 16px;
            color: var(--text);
        }
        .notification-type {
            display: inline-block;
            padding: 4px 8px;
            background: var(--primary);
            color: black;
            border-radius: 4px;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
        }
        .notification-time {
            font-size: 12px;
            color: var(--text-muted);
        }
        .empty-state {
            text-align: center;
            padding: 40px;
            color: var(--text-muted);
        }
    </style>
</head>
<body>

<!-- NAVBAR -->
<div class="navbar">
    <div class="logo">SkillSwap</div>
    <div class="nav-links">
        <a href="dashboard.php">Dashboard</a>
        <a href="profile.php">My Skills</a>
        <a href="requests.php">Requests</a>
        <a href="notifications.php">Notifications</a>
        <a href="logout.php">Logout</a>
    </div>
</div>

<!-- MAIN CONTAINER -->
<div class="container">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;">
        <div>
            <h2>Notifications 🔔</h2>
            <p style="color: var(--text-muted); margin: 0;">You have <?php echo $unread_notification_count; ?> unread notification<?php echo $unread_notification_count != 1 ? 's' : ''; ?></p>
        </div>
        <?php if ($unread_notification_count > 0): ?>
            <a href="notifications.php?mark_all_read=1" style="padding: 10px 20px; background: var(--primary); color: black; border-radius: 6px; text-decoration: none; font-weight: 600;">Mark All as Read</a>
        <?php endif; ?>
    </div>

    <?php if (count($user_notifications) > 0): ?>
        <?php foreach ($user_notifications as $notif): ?>
            <div class="notification-item <?php echo !$notif['is_read'] ? 'unread' : 'read'; ?>">
                <div class="notification-header">
                    <div style="flex: 1;">
                        <div class="notification-title"><?php echo htmlspecialchars($notif['title']); ?></div>
                        <span class="notification-type"><?php echo htmlspecialchars($notif['type']); ?></span>
                    </div>
                    <div style="display: flex; gap: 8px;">
                        <?php if (!$notif['is_read']): ?>
                            <a href="notifications.php?mark_read=<?php echo $notif['id']; ?>" style="padding: 6px 12px; background: var(--primary); color: black; border-radius: 4px; text-decoration: none; font-size: 12px; font-weight: 600; display: inline-block;">Mark as Read</a>
                        <?php endif; ?>
                        <a href="notifications.php?delete=<?php echo $notif['id']; ?>" style="padding: 6px 12px; background: var(--danger); color: black; border-radius: 4px; text-decoration: none; font-size: 12px; font-weight: 600; display: inline-block;" onclick="return confirm('Delete this notification?');">🗑️ Delete</a>
                    </div>
                </div>
                <p style="margin: 10px 0; color: var(--text);"><?php echo htmlspecialchars($notif['message']); ?></p>
                <div class="notification-time"><?php echo date('M d, Y • H:i', strtotime($notif['created_at'])); ?></div>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div class="empty-state">
            <div style="font-size: 48px; margin-bottom: 20px;">📭</div>
            <h3>No Notifications Yet</h3>
            <p>Check back later when people interact with your skills!</p>
            <a href="dashboard.php" style="margin-top: 20px; display: inline-block; padding: 10px 20px; background: var(--primary); color: black; border-radius: 6px; text-decoration: none; font-weight: 600;">Back to Dashboard</a>
        </div>
    <?php endif; ?>
</div>

</body>
</html>
