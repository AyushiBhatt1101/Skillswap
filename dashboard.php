<?php
session_start();
include_once "config/Database.php";
include_once "classes/User.php";
include_once "classes/Skill.php";
include_once "classes/Notification.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: login.html");
    exit;
}

$current_user_id = $_SESSION['user_id'];
$current_page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$selected_category_id = isset($_GET['category']) ? (int)$_GET['category'] : null;
$search_term = isset($_GET['search']) ? $_GET['search'] : '';

// Initialize database connection
$db = new Database();

// Initialize objects to manage skills and notifications
$skill_manager = new Skill($db);
$notification_manager = new Notification($db);

// Get all available skill categories
$all_categories = $skill_manager->getCategories();

// Get the current user's own skills
$my_own_skills = $skill_manager->getUserSkills($current_user_id);

// Check if a search or category filter was requested
$is_search_performed = (!empty($search_term) || !is_null($selected_category_id) && $selected_category_id > 0);

// Search and display skills from other users only if a search was performed
if ($is_search_performed) {
    $skill_search_results = $skill_manager->searchSkills($search_term, $selected_category_id, $current_page, 12, $current_user_id);
} else {
    $skill_search_results = [
        'skills' => [],
        'total' => 0,
        'pagination' => null
    ];
}

// Get recent notifications for the current user
$recent_notifications = $notification_manager->getNotifications($current_user_id, true, 5);
$unread_notification_count = $notification_manager->getUnreadCount($current_user_id);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard — SkillSwap</title>
    <link rel="stylesheet" href="style.css">
    <script src="theme.js"></script>
    <style>
        .pagination {
            display: flex;
            justify-content: center;
            gap: 10px;
            margin-top: 40px;
            flex-wrap: wrap;
        }
        .pagination a, .pagination span {
            padding: 10px 15px;
            border: 1px solid var(--border);
            border-radius: 6px;
            text-decoration: none;
            color: var(--text);
            background: var(--card-bg);
            transition: all 0.3s;
        }
        .pagination a:hover {
            background: var(--primary);
            color: black;
        }
        .pagination .active {
            background: var(--primary);
            color: black;
            border-color: var(--primary);
        }
        .notification {
            padding: 15px;
            background: var(--card-bg);
            border-left: 4px solid var(--primary);
            border-radius: 6px;
            margin-bottom: 10px;
        }
        .filter-bar {
            display: flex;
            gap: 15px;
            margin-bottom: 25px;
            flex-wrap: wrap;
        }
        .filter-bar select, .filter-bar input {
            padding: 10px;
            border: 1px solid var(--border);
            border-radius: 6px;
            background: var(--card-bg);
            color: var(--text);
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
        <?php if ($unread_notification_count > 0): ?>
            <a href="notifications.php" style="background: var(--danger); color: black; padding: 8px 12px; border-radius: 6px;">Notifications (<?php echo $unread_notification_count; ?>)</a>
        <?php endif; ?>
        <a href="logout.php">Logout</a>
    </div>
</div>

<!-- MAIN CONTAINER -->
<div class="container">
    <h2>Welcome, <?php echo htmlspecialchars($_SESSION['name']); ?>! 👋</h2>
    <p style="color: var(--text-muted); margin-bottom: 25px;">Discover skills and connect with learners in the community</p>

    <!-- SEARCH & FILTER -->
    <div class="filter-bar">
        <input type="text" id="searchInput" placeholder="Search skills..." value="<?php echo htmlspecialchars($search_term); ?>" style="flex: 1; min-width: 200px;">
        <select id="categoryFilter" onchange="filterSkills()">
            <option value="">All Categories</option>
            <?php foreach ($all_categories as $cat): ?>
                <option value="<?php echo $cat['id']; ?>" <?php echo ($selected_category_id == $cat['id']) ? 'selected' : ''; ?>>
                    <?php echo $cat['icon']; ?> <?php echo htmlspecialchars($cat['name']); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <button onclick="searchSkills()" style="padding: 10px 20px; background: var(--primary); color: black; border: none; border-radius: 6px; cursor: pointer; font-weight: 600;">Search</button>
    </div>

    <!-- NOTIFICATIONS -->
    <?php if (count($recent_notifications) > 0): ?>
        <div style="margin-bottom: 40px;">
            <h3 style="margin-bottom: 15px;">📬 Your Notifications</h3>
            <?php foreach ($recent_notifications as $notif): ?>
                <div class="notification">
                    <strong><?php echo htmlspecialchars($notif['title']); ?></strong>
                    <p><?php echo htmlspecialchars($notif['message']); ?></p>
                    <small style="color: var(--text-muted);"><?php echo date('M d, Y H:i', strtotime($notif['created_at'])); ?></small>
                </div>
            <?php endforeach; ?>
            <a href="notifications.php" style="color: var(--cyan);">View all notifications →</a>
            <hr style="margin: 30px 0; border: none; border-top: 1px solid var(--border);">
        </div>
    <?php endif; ?>

    <!-- MY SKILLS -->
    <h3 style="margin-top: 40px; margin-bottom: 15px;">⭐ My Skills (<?php echo count($my_own_skills); ?>)</h3>
    <?php if (count($my_own_skills) > 0): ?>
        <div class="skills-grid">
            <?php foreach ($my_own_skills as $skill): ?>
                <div class="skill">
                    <h3><?php echo htmlspecialchars($skill['skill_name']); ?></h3>
                    <?php if (!empty($skill['category_name'])): ?>
                        <span style="display: inline-block; background: var(--primary); color: black; padding: 4px 8px; border-radius: 4px; font-size: 12px; font-weight: 600; margin-bottom: 10px;">
                            <?php echo htmlspecialchars($skill['category_name']); ?>
                        </span>
                    <?php endif; ?>
                    <?php if ($skill['description']): ?>
                        <p><?php echo htmlspecialchars(substr($skill['description'], 0, 100)); ?>...</p>
                    <?php endif; ?>
                    <?php if ($skill['session_datetime'] && $skill['session_datetime'] !== '0000-00-00 00:00:00'): ?>
                        <p style="font-size: 12px; color: var(--text-muted);">📅 <?php echo date('M d, Y h:i A', strtotime($skill['session_datetime'])); ?></p>
                    <?php endif; ?>
                    <div class="skill-actions" style="display: flex; gap: 10px;">
                        <a href="profile.php?edit=<?php echo $skill['id']; ?>" style="flex: 1; padding: 8px 16px; background: var(--primary); color: black; border-radius: 6px; text-decoration: none; font-weight: 600; text-align: center;">Edit</a>
                        <a href="delete_skill.php?id=<?php echo $skill['id']; ?>" style="flex: 1; padding: 8px 16px; background: var(--danger); color: black; border-radius: 6px; text-decoration: none; font-weight: 600; text-align: center;" onclick="return confirm('Delete this skill?');">Delete</a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <p style="color: var(--text-muted);">You haven't added any skills yet. <a href="profile.php" style="color: var(--cyan);">Add your first skill →</a></p>
    <?php endif; ?>

    <hr style="margin: 40px 0; border: none; border-top: 1px solid var(--border);">

    <!-- AVAILABLE SKILLS -->
    <h3 style="margin-top: 40px; margin-bottom: 15px;">🌍 Community Skills</h3>
    <?php if (isset($skill_search_results['skills']) && count($skill_search_results['skills']) > 0): ?>
        <div class="skills-grid">
            <?php foreach ($skill_search_results['skills'] as $skill): ?>
                <div class="skill">
                    <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 10px;">
                        <div style="flex: 1;">
                            <h3><?php echo htmlspecialchars($skill['skill_name']); ?></h3>
                            <p style="font-size: 12px; color: var(--text-muted); margin: 0;">By <b><?php echo htmlspecialchars($skill['user_name']); ?></b></p>
                            <?php if (!empty($skill['category_name'])): ?>
                                <span style="display: inline-block; background: var(--primary); color: black; padding: 4px 8px; border-radius: 4px; font-size: 10px; font-weight: 600; margin-top: 5px;">
                                    <?php echo $skill['category_name']; ?>
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php if ($skill['description']): ?>
                        <p><?php echo htmlspecialchars(substr($skill['description'], 0, 80)); ?>...</p>
                    <?php endif; ?>
                    <?php if ($skill['session_datetime'] && $skill['session_datetime'] !== '0000-00-00 00:00:00'): ?>
                        <p style="font-size: 12px; color: var(--text-muted);">📅 <?php echo date('M d, Y h:i A', strtotime($skill['session_datetime'])); ?></p>
                    <?php endif; ?>
                    <?php if ($skill['duration']): ?>
                        <p style="font-size: 12px; color: var(--text-muted);">⏱️ <?php echo $skill['duration']; ?> minutes</p>
                    <?php endif; ?>
                    <!-- DEBUG: Show IDs -->
                    <!-- <p style="font-size: 10px; color: #888; margin: 5px 0;">DEBUG: id=<?php echo $skill['id'] ?? 'NULL'; ?> | user_id=<?php echo $skill['user_id'] ?? 'NULL'; ?></p> -->
                    <form method="POST" action="send_request.php" style="margin-top: 10px;">
                        <input type="hidden" name="skill_id" value="<?php echo $skill['id']; ?>">
                        <input type="hidden" name="receiver_id" value="<?php echo $skill['user_id']; ?>">
                        <button type="submit" style="width: 100%; padding: 10px; background: var(--primary); color: black; border: none; border-radius: 6px; font-weight: 600; cursor: pointer;">Request to Learn</button>
                    </form>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- PAGINATION -->
        <?php if (isset($skill_search_results['pagination'])): ?>
            <div class="pagination">
                <?php if ($current_page > 1): ?>
                    <a href="dashboard.php?page=1<?php echo ($search_term ? '&search=' . urlencode($search_term) : '') . ($selected_category_id ? '&category=' . $selected_category_id : ''); ?>">« First</a>
                    <a href="dashboard.php?page=<?php echo $current_page - 1 . ($search_term ? '&search=' . urlencode($search_term) : '') . ($selected_category_id ? '&category=' . $selected_category_id : ''); ?>">‹ Prev</a>
                <?php endif; ?>

                <?php if (isset($skill_search_results['pagination']['start_page'])): ?>
                    <?php for ($i = $skill_search_results['pagination']['start_page']; $i <= $skill_search_results['pagination']['end_page']; $i++): ?>
                        <?php if ($i == $current_page): ?>
                            <span class="active"><?php echo $i; ?></span>
                        <?php else: ?>
                            <a href="dashboard.php?page=<?php echo $i . ($search_term ? '&search=' . urlencode($search_term) : '') . ($selected_category_id ? '&category=' . $selected_category_id : ''); ?>"><?php echo $i; ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>
                <?php endif; ?>

                <?php if (isset($skill_search_results['pagination']['next_page']) && $skill_search_results['pagination']['next_page']): ?>
                    <a href="dashboard.php?page=<?php echo $current_page + 1 . ($search_term ? '&search=' . urlencode($search_term) : '') . ($selected_category_id ? '&category=' . $selected_category_id : ''); ?>">Next ›</a>
                <?php endif; ?>

                <?php if (isset($skill_search_results['pagination']['last_page']) && $skill_search_results['pagination']['last_page'] && $skill_search_results['pagination']['last_page'] != $current_page): ?>
                    <a href="dashboard.php?page=<?php echo $skill_search_results['pagination']['last_page'] . ($search_term ? '&search=' . urlencode($search_term) : '') . ($selected_category_id ? '&category=' . $selected_category_id : ''); ?>">Last »</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    <?php else: ?>
        <?php if ($is_search_performed): ?>
            <div class="empty-state" style="padding: 40px 20px; text-align: center; background: var(--card-bg); border: 1px dashed var(--border); border-radius: 12px; color: var(--text-muted);">
                <p style="font-size: 32px; margin-bottom: 12px;">🔍</p>
                <h4 style="font-size: 15px; font-weight: 600; color: black; margin-bottom: 5px;">No Skills Match</h4>
                <p style="font-size: 13px; color: var(--text-muted); max-width: 400px; margin: 0 auto; line-height: 1.4;">There is no skills match from the search. Try adjusting your search or filters.</p>
            </div>
        <?php else: ?>
            <div class="empty-state" style="padding: 40px 20px; text-align: center; background: var(--card-bg); border: 1px dashed var(--border); border-radius: 12px; color: var(--text-muted);">
                <p style="font-size: 32px; margin-bottom: 12px;">🔍</p>
                <h4 style="font-size: 15px; font-weight: 600; color: black; margin-bottom: 5px;">Discover Community Skills</h4>
                <p style="font-size: 13px; color: var(--text-muted); max-width: 400px; margin: 0 auto; line-height: 1.4;">Type a keyword in the search bar or select a category filter above to find learning opportunities in your community.</p>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<script>
function searchSkills() {
    const search = document.getElementById('searchInput').value;
    const category = document.getElementById('categoryFilter').value;
    let url = 'dashboard.php?page=1';
    if (search) url += '&search=' + encodeURIComponent(search);
    if (category) url += '&category=' + category;
    window.location.href = url;
}

function filterSkills() {
    searchSkills();
}

document.getElementById('searchInput').addEventListener('keypress', function(e) {
    if (e.key === 'Enter') searchSkills();
});
</script>

</body>
</html>
