<?php
session_start();
include "config/Database.php";
include "classes/Skill.php";
include "classes/User.php";
include "includes/helpers.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: login.html");
    exit;
}

$current_user_id = $_SESSION['user_id'];

// Initialize database connection
$db = new Database();
$skill_manager = new Skill($db);
$user_account = new User($db);

$success_message = '';
$error_message = '';

// Check for success/error messages from URL (after redirect)
if (isset($_GET['success'])) {
    $success_message = htmlspecialchars($_GET['success']);
}
if (isset($_GET['error'])) {
    $error_message = htmlspecialchars($_GET['error']);
}

// Get user's profile information
$user_profile = $user_account->getUserById($current_user_id);

// Handle adding or updating a skill
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $skill_title = $_POST['skill_name'] ?? '';
    $skill_description = $_POST['description'] ?? '';
    $skill_category = !empty($_POST['category_id']) ? intval($_POST['category_id']) : null;
    $expertise_level = $_POST['skill_level'] ?? 'intermediate';
    $session_date_time = !empty($_POST['session_datetime']) ? $_POST['session_datetime'] : null;
    $session_duration = !empty($_POST['duration']) ? intval($_POST['duration']) : null;
    $online_meeting_link = $_POST['meeting_link'] ?? '';
    
    $skill_information = [
        'skill_name' => $skill_title,
        'description' => $skill_description,
        'category_id' => $skill_category,
        'skill_level' => $expertise_level,
        'session_datetime' => $session_date_time,
        'duration' => $session_duration,
        'meeting_link' => $online_meeting_link
    ];

    // Check if user is uploading resource files
    if (!empty($_FILES['notes_file']['name'])) {
        $file_check = validateFileUpload($_FILES['notes_file']);
        if (!$file_check['valid']) {
            $error_message = $file_check['message'];
        } else {
            $file_upload_folder = 'uploads/';
            if (!is_dir($file_upload_folder)) mkdir($file_upload_folder, 0755, true);
            
            if (move_uploaded_file($_FILES['notes_file']['tmp_name'], $file_upload_folder . $file_check['filename'])) {
                $skill_information['notes_file'] = $file_check['filename'];
            }
        }
    }

    // Save the skill if no errors
    if (empty($error_message)) {
        if (isset($_POST['edit_id']) && is_numeric($_POST['edit_id'])) {
            // Update existing skill
            if ($skill_manager->updateSkill($_POST['edit_id'], $current_user_id, $skill_information)) {
                // Redirect to prevent form resubmission
                header("Location: profile.php?success=Skill updated successfully!");
                exit;
            } else {
                $error_message = 'Could not update the skill';
            }
        } else {
            // Add new skill
            $add_result = $skill_manager->addSkill($current_user_id, $skill_information);
            if ($add_result['success']) {
                // Redirect to prevent form resubmission and refresh list
                header("Location: profile.php?success=Skill added successfully!");
                exit;
            } else {
                $error_message = $add_result['message'];
            }
        }
    }
}

// Load all user's skills and categories
$user_skill_list = $skill_manager->getUserSkills($current_user_id);
$available_categories = $skill_manager->getCategories();

// Check if we're editing an existing skill
$editing_skill = null;
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $editing_skill = $skill_manager->getSkillById($_GET['edit']);
    if (!$editing_skill || $editing_skill['user_id'] != $current_user_id) {
        $editing_skill = null;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $editing_skill ? 'Edit' : 'Add'; ?> Skill — SkillSwap</title>
    <link rel="stylesheet" href="style.css">
    <script src="theme.js"></script>
    <style>
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--text);
        }
        .form-group input,
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 10px;
            border: 1px solid var(--border);
            border-radius: 6px;
            background: var(--card-bg);
            color: var(--text);
            font-family: inherit;
            font-size: 14px;
        }
        .form-group textarea {
            min-height: 100px;
            resize: vertical;
        }
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        @media (max-width: 600px) {
            .form-row {
                grid-template-columns: 1fr;
            }
        }
        .form-actions {
            display: flex;
            gap: 10px;
            margin-top: 30px;
        }
        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 6px;
            font-weight: 600;
            cursor: pointer;
            font-size: 14px;
            transition: all 0.3s;
        }
        .btn-primary {
            background: var(--primary);
            color: black;
        }
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 123, 255, 0.3);
        }
        .btn-secondary {
            background: var(--border);
            color: var(--text);
        }
        .btn-secondary:hover {
            background: var(--text-muted);
        }
        .alert {
            padding: 15px;
            border-radius: 6px;
            margin-bottom: 20px;
        }
        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        .skills-section {
            margin-top: 40px;
        }
        .skill-card {
            background: var(--card-bg);
            padding: 20px;
            border-radius: 6px;
            margin-bottom: 15px;
            border-left: 4px solid var(--primary);
        }
        .skill-card-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 10px;
        }
        .skill-actions {
            display: flex;
            gap: 10px;
        }
        .skill-actions a, .skill-actions button {
            padding: 6px 12px;
            border: none;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
        }
        .btn-edit {
            background: var(--primary);
            color: black;
        }
        .btn-delete {
            background: var(--danger);
            color: black;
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
        <a href="logout.php">Logout</a>
    </div>
</div>

<!-- MAIN CONTAINER -->
<div class="container">
    <h2><?php echo $editing_skill ? 'Edit' : 'Add'; ?> Your Skill</h2>
    <p style="color: var(--text-muted); margin-bottom: 25px;">Share your expertise and help others learn</p>

    <?php if ($success_message): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($success_message); ?></div>
    <?php endif; ?>

    <?php if ($error_message): ?>
        <div class="alert alert-error"><?php echo htmlspecialchars($error_message); ?></div>
    <?php endif; ?>

    <!-- SKILL FORM -->
    <form method="POST" enctype="multipart/form-data">
        <?php if ($editing_skill): ?>
            <input type="hidden" name="edit_id" value="<?php echo $editing_skill['id']; ?>">
        <?php endif; ?>

        <div class="form-group">
            <label for="skill_name">Skill Name *</label>
            <input type="text" id="skill_name" name="skill_name" required 
                   value="<?php echo $editing_skill ? htmlspecialchars($editing_skill['skill_name']) : ''; ?>" 
                   placeholder="e.g., Web Development, Photography, Spanish">
        </div>

        <div class="form-group">
            <label for="description">Description</label>
            <textarea id="description" name="description" 
                      placeholder="Describe your skill, what learners will gain, your experience level..."><?php echo $editing_skill ? htmlspecialchars($editing_skill['description']) : ''; ?></textarea>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="category_id">Category</label>
                <select id="category_id" name="category_id">
                    <option value="">Select a category</option>
                    <?php foreach ($available_categories as $cat): ?>
                        <option value="<?php echo $cat['id']; ?>" 
                                <?php echo ($editing_skill && $editing_skill['category_id'] == $cat['id']) ? 'selected' : ''; ?>>
                            <?php echo $cat['icon']; ?> <?php echo htmlspecialchars($cat['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="skill_level">Your Level</label>
                <select id="skill_level" name="skill_level">
                    <option value="beginner" <?php echo ($editing_skill && $editing_skill['skill_level'] == 'beginner') ? 'selected' : ''; ?>>Beginner</option>
                    <option value="intermediate" <?php echo (!$editing_skill || $editing_skill['skill_level'] == 'intermediate') ? 'selected' : ''; ?>>Intermediate</option>
                    <option value="advanced" <?php echo ($editing_skill && $editing_skill['skill_level'] == 'advanced') ? 'selected' : ''; ?>>Advanced</option>
                    <option value="expert" <?php echo ($editing_skill && $editing_skill['skill_level'] == 'expert') ? 'selected' : ''; ?>>Expert</option>
                </select>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="session_datetime">Session Date & Time</label>
                <input type="datetime-local" id="session_datetime" name="session_datetime" 
                       value="<?php echo $editing_skill && $editing_skill['session_datetime'] ? str_replace(' ', 'T', substr($editing_skill['session_datetime'], 0, 16)) : ''; ?>">
            </div>

            <div class="form-group">
                <label for="duration">Duration (minutes)</label>
                <input type="number" id="duration" name="duration" min="15" step="15" 
                       value="<?php echo $editing_skill ? htmlspecialchars($editing_skill['duration']) : '60'; ?>" 
                       placeholder="60">
            </div>
        </div>

        <div class="form-group">
            <label for="meeting_link">Meeting Link (Zoom, Google Meet, etc.)</label>
            <input type="url" id="meeting_link" name="meeting_link" 
                   value="<?php echo $editing_skill ? htmlspecialchars($editing_skill['meeting_link']) : ''; ?>" 
                   placeholder="https://zoom.us/meeting/...">
        </div>

        <div class="form-group">
            <label style="font-weight: 600; margin-bottom: 8px;">Upload Resources (PDF, DOC, Images)</label>
            <div class="file-upload-area" id="uploadArea" style="margin-top: 5px;">
                <div class="upload-icon">📤</div>
                <div class="upload-label">
                    <span>Click to browse</span> or drag and drop your file here
                </div>
                <input type="file" id="notes_file" name="notes_file" 
                       accept=".pdf,.doc,.docx,.png,.jpg,.jpeg">
                <div id="file-name-display" class="file-name-display" style="display: none; margin-top: 12px; font-weight: 600;"></div>
                <small style="color: var(--text-muted); display: block; margin-top: 10px;">Max size: 10MB</small>
            </div>
            <?php if ($editing_skill && $editing_skill['notes_file']): ?>
                <div style="margin-top: 12px; font-size: 13px; padding: 10px; background: rgba(56, 189, 248, 0.05); border: 1px dashed var(--cyan); border-radius: 8px; display: inline-flex; align-items: center; gap: 8px;">
                    <span>📄 Current file:</span>
                    <a href="uploads/<?php echo htmlspecialchars($editing_skill['notes_file']); ?>" target="_blank" style="color: var(--cyan); font-weight: 600; text-decoration: none;"><?php echo htmlspecialchars($editing_skill['notes_file']); ?></a>
                </div>
            <?php endif; ?>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">
                <?php echo $editing_skill ? '✓ Update Skill' : '+ Add Skill'; ?>
            </button>
            <a href="profile.php" class="btn btn-secondary">Cancel</a>
        </div>
    </form>

    <!-- MY SKILLS SECTION -->
    <?php if (count($user_skill_list) > 0): ?>
        <div class="skills-section">
            <h3>Your Skills (<?php echo count($user_skill_list); ?>)</h3>

            <?php foreach ($user_skill_list as $skill): ?>
                <div class="skill-card">
                    <div class="skill-card-header">
                        <div style="flex: 1;">
                            <h4 style="margin: 0 0 5px 0;"><?php echo htmlspecialchars($skill['skill_name']); ?></h4>
                            <p style="margin: 0; font-size: 12px; color: var(--text-muted);">
                                <?php echo htmlspecialchars($skill['category_name'] ?? 'Uncategorized'); ?> 
                                • <?php echo ucfirst(htmlspecialchars($skill['skill_level'])); ?>
                            </p>
                            <?php if ($skill['session_datetime'] && $skill['session_datetime'] !== '0000-00-00 00:00:00'): ?>
                                <p style="margin: 5px 0 0 0; font-size: 12px; color: var(--text-muted);">
                                    📅 <?php echo date('M d, Y h:i A', strtotime($skill['session_datetime'])); ?>
                                    <?php if ($skill['duration']): ?>
                                        • ⏱️ <?php echo htmlspecialchars($skill['duration']); ?> mins
                                    <?php endif; ?>
                                </p>
                            <?php elseif ($skill['duration']): ?>
                                <p style="margin: 5px 0 0 0; font-size: 12px; color: var(--text-muted);">
                                    ⏱️ <?php echo htmlspecialchars($skill['duration']); ?> mins
                                </p>
                            <?php endif; ?>
                        </div>
                        <div class="skill-actions">
                            <a href="profile.php?edit=<?php echo $skill['id']; ?>" class="btn-edit">Edit</a>
                            <a href="delete_skill.php?id=<?php echo $skill['id']; ?>" class="btn-delete" 
                               onclick="return confirm('Delete this skill? This cannot be undone.');">Delete</a>
                        </div>
                    </div>
                    <?php if ($skill['description']): ?>
                        <p style="margin: 10px 0; font-size: 14px;"><?php echo htmlspecialchars(truncate($skill['description'], 150)); ?></p>
                    <?php endif; ?>
                    <small style="color: var(--text-muted);">Added <?php echo timeAgo($skill['created_at']); ?></small>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <!-- DANGER ZONE: DELETE ACCOUNT -->
    <hr style="margin: 40px 0; border: none; border-top: 1px solid var(--border);">
    <div style="padding: 25px; background: rgba(239, 68, 68, 0.03); border: 1px solid rgba(239, 68, 68, 0.2); border-radius: 12px; margin-bottom: 30px;">
        <h3 style="color: #ef4444; margin-top: 0; display: flex; align-items: center; gap: 8px;">⚠️ Danger Zone</h3>
        <p style="color: var(--text-muted); font-size: 14px; margin-bottom: 20px; line-height: 1.5;">Permanently delete your SkillSwap account, including all your skills, active requests, mutual swaps, ratings, and chat messages. This action is irreversible.</p>
        
        <form method="POST" action="delete_account.php" id="deleteAccountForm">
            <div class="form-group" style="margin-bottom: 15px; max-width: 400px;">
                <label for="confirm_email" style="font-size: 13px; font-weight: 600; color: var(--text); display: block; margin-bottom: 8px;">Confirm Email Address</label>
                <input type="email" id="confirm_email" name="confirm_email" required placeholder="you@example.com" style="border: 1px solid rgba(239, 68, 68, 0.3); padding: 10px; width: 100%; border-radius: 6px; background: var(--card-bg); color: var(--text);">
            </div>
            <button type="submit" class="btn" style="background: #ef4444; color: black; padding: 10px 20px; font-weight: 600; border: none; border-radius: 6px; cursor: pointer; font-size: 14px;">🗑️ Delete Account</button>
        </form>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const fileInput = document.getElementById('notes_file');
    const uploadArea = document.getElementById('uploadArea');
    const nameDisplay = document.getElementById('file-name-display');

    if (!fileInput || !uploadArea || !nameDisplay) return;

    // Trigger file dialog when clicking anywhere inside the upload area (except direct file input)
    uploadArea.addEventListener('click', function(e) {
        if (e.target !== fileInput) {
            fileInput.click();
        }
    });

    // Update display when file is selected
    fileInput.addEventListener('change', function() {
        if (fileInput.files && fileInput.files.length > 0) {
            nameDisplay.textContent = '📄 Selected: ' + fileInput.files[0].name;
            nameDisplay.style.display = 'block';
        } else {
            nameDisplay.style.display = 'none';
        }
    });

    // Drag-and-drop highlight handlers
    ['dragenter', 'dragover'].forEach(eventName => {
        uploadArea.addEventListener(eventName, function(e) {
            e.preventDefault();
            e.stopPropagation();
            uploadArea.style.borderColor = 'var(--cyan)';
            uploadArea.style.background = 'rgba(56, 189, 248, 0.1)';
        }, false);
    });

    ['dragleave', 'drop'].forEach(eventName => {
        uploadArea.addEventListener(eventName, function(e) {
            e.preventDefault();
            e.stopPropagation();
            uploadArea.style.borderColor = '';
            uploadArea.style.background = '';
        }, false);
    });

    uploadArea.addEventListener('drop', function(e) {
        const dt = e.dataTransfer;
        const files = dt.files;
        if (files && files.length > 0) {
            fileInput.files = files;
            // Trigger change event to update the label
            const event = new Event('change');
            fileInput.dispatchEvent(event);
        }
    }, false);

    // Danger Zone client-side email confirmation validation
    const deleteForm = document.getElementById('deleteAccountForm');
    if (deleteForm) {
        deleteForm.addEventListener('submit', function(e) {
            const confirmEmail = document.getElementById('confirm_email').value.trim();
            if (!confirmEmail) {
                alert('Please enter your email address to confirm deletion.');
                e.preventDefault();
                return;
            }
            if (!confirmEmail.includes('@') || confirmEmail.length < 5) {
                alert('Please enter a valid email address.');
                e.preventDefault();
                return;
            }
            if (!confirm('WARNING: Are you absolutely sure you want to permanently delete your account? This action is irreversible and all your data will be destroyed.')) {
                e.preventDefault();
            }
        });
    }
});
</script>

</body>
</html>
