<?php
session_start();
include "config/Database.php";
include "classes/Skill.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: login.html");
    exit;
}

$current_user_id = $_SESSION['user_id'];
$skill_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if (!$skill_id) {
    header("Location: profile.php?error=Invalid skill ID");
    exit;
}

// Initialize database and skill manager
$db = new Database();
$skill_manager = new Skill($db);

// Delete skill (verifies ownership inside)
if ($skill_manager->deleteSkill($skill_id, $current_user_id)) {
    // Redirect with success message
    header("Location: profile.php?success=" . urlencode("Skill deleted successfully!"));
    exit;
} else {
    // Redirect with error message
    header("Location: profile.php?error=" . urlencode("Could not delete skill. You may not have permission or the skill doesn't exist."));
    exit;
}
?>
