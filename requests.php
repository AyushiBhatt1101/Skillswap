<?php
session_start();
include_once "config/Database.php";
include_once "classes/Request.php";
include_once "classes/Skill.php";
include_once "classes/Notification.php";

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.html");
    exit;
}

$current_user_id = $_SESSION['user_id'];

// Initialize database and managers
$db = new Database();
$request_handler = new Request($db);
$skill_manager = new Skill($db);
$notification_manager = new Notification($db);

// Fetch unread notifications for navbar
$unread_notification_count = $notification_manager->getUnreadCount($current_user_id);

// Get skill exchange requests SENT BY current user
$outgoing_requests = $request_handler->getSentRequests($current_user_id);

// Get skill exchange requests RECEIVED BY current user
$incoming_requests = $request_handler->getReceivedRequests($current_user_id);

// GROUPING LOGIC: Combine all accepted swaps involving the same two users
$connections = [];

// Process incoming accepted requests (where current user is receiving/teaching)
foreach ($incoming_requests as $req) {
    if ($req['status'] === 'accepted') {
        $partner_id = $req['sender_id'];
        if (!isset($connections[$partner_id])) {
            $connections[$partner_id] = [
                'partner_id' => $partner_id,
                'partner_name' => $req['sender_name'],
                'partner_email' => $req['sender_email'],
                'partner_bio' => $req['sender_bio'],
                'partner_avatar' => $req['avatar'],
                'meeting_date' => $req['meeting_date'],
                'meeting_time' => $req['meeting_time'],
                'meeting_link' => $req['meeting_link'],
                'notes' => $req['notes'],
                'request_id' => $req['id'], // Primary request ID for chat/deletion
                'teaching' => [],
                'learning' => []
            ];
        }
        $connections[$partner_id]['teaching'][] = $req['skill_name'];
    }
}

// Process outgoing accepted requests (where current user is sending/learning)
foreach ($outgoing_requests as $req) {
    if ($req['status'] === 'accepted') {
        $partner_id = $req['receiver_id'];
        if (!isset($connections[$partner_id])) {
            $connections[$partner_id] = [
                'partner_id' => $partner_id,
                'partner_name' => $req['receiver_name'],
                'partner_email' => $req['receiver_email'],
                'partner_bio' => $req['receiver_bio'],
                'partner_avatar' => $req['avatar'],
                'meeting_date' => $req['meeting_date'],
                'meeting_time' => $req['meeting_time'],
                'meeting_link' => $req['meeting_link'],
                'notes' => $req['notes'],
                'request_id' => $req['id'], // Primary request ID for chat/deletion
                'teaching' => [],
                'learning' => []
            ];
        }
        $connections[$partner_id]['learning'][] = $req['skill_name'];
    }
}

// Filter lists to show ONLY pending and rejected requests in incoming/outgoing sections
$incoming_pending = [];
foreach ($incoming_requests as $req) {
    if ($req['status'] !== 'accepted') {
        $incoming_pending[] = $req;
    }
}

$outgoing_pending = [];
foreach ($outgoing_requests as $req) {
    if ($req['status'] !== 'accepted') {
        $outgoing_pending[] = $req;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Requests — SkillSwap</title>
<link rel="stylesheet" href="style.css">
<script src="theme.js"></script>
<style>
  .request-card {
    padding: 24px;
    background: var(--card-bg);
    border: 1px solid var(--border);
    border-radius: 12px;
    margin-bottom: 20px;
    transition: all 0.3s ease;
  }
  .request-card:hover {
    border-color: rgba(56, 189, 248, 0.4);
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.3);
  }
  .request-status {
    display: inline-block;
    padding: 6px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
    margin-top: 10px;
  }
  .status-pending {
    background: rgba(250, 204, 21, 0.2);
    color: var(--warning);
  }
  .status-accepted {
    background: rgba(74, 222, 128, 0.2);
    color: var(--success);
  }
  .status-rejected {
    background: rgba(248, 113, 113, 0.2);
    color: var(--danger);
  }
  .empty-state {
    padding: 40px 20px;
    text-align: center;
    background: var(--card-bg);
    border: 1px dashed var(--border);
    border-radius: 10px;
    color: var(--text-muted);
  }
  .alert {
    padding: 15px;
    border-radius: 8px;
    margin-bottom: 20px;
    font-weight: 500;
  }
  .alert-success {
    background: rgba(74, 222, 128, 0.1);
    color: var(--success);
    border: 1px solid rgba(74, 222, 128, 0.2);
  }
  .alert-error {
    background: rgba(248, 113, 113, 0.1);
    color: var(--danger);
    border: 1px solid rgba(248, 113, 113, 0.2);
  }
</style>
</head>

<body>

<!-- NAVBAR -->
<div class="navbar">
  <div class="logo" onclick="window.location.href='dashboard.php'">SkillSwap</div>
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

  <h2>📩 Skill Requests & Swaps</h2>
  <p style="color: var(--text-muted); margin-bottom: 30px;">Manage active skill swaps, incoming requests, and pending sent invites</p>

  <!-- URL Alerts -->
  <?php if (isset($_GET['success'])): ?>
    <div class="alert alert-success">
      <?php echo htmlspecialchars($_GET['success']); ?>
    </div>
  <?php endif; ?>
  <?php if (isset($_GET['error'])): ?>
    <div class="alert alert-error">
      <?php echo htmlspecialchars($_GET['error']); ?>
    </div>
  <?php endif; ?>

  <!-- ACTIVE CONNECTED SWAPS SECTION (UNIFIED SINGLE CARD PER PARTNER) -->
  <h3 style="margin-top: 20px; margin-bottom: 20px; color: var(--success); display: flex; align-items: center; gap: 8px;">🤝 Active Skill Swaps (<?php echo count($connections); ?>)</h3>
  
  <?php if (!empty($connections)): ?>
    <?php foreach ($connections as $partner_id => $conn): ?>
      <div class="request-card" style="border: 1px solid var(--success); background: rgba(16, 185, 129, 0.02); position: relative; overflow: hidden; border-radius: 16px;">
        <!-- Glow indicator on left side -->
        <div style="position: absolute; top: 0; left: 0; width: 4px; height: 100%; background: var(--success);"></div>
        
        <div style="display: flex; justify-content: space-between; align-items: start; flex-wrap: wrap; gap: 15px; padding-left: 5px;">
          <div style="flex: 1; min-width: 250px;">
            <span style="display: inline-block; background: var(--success); color: black; padding: 4px 8px; border-radius: 4px; font-size: 11px; font-weight: 700; text-transform: uppercase; margin-bottom: 8px;">🤝 Connected</span>
            <h3 style="margin: 0 0 5px 0; font-size: 22px; color: var(--text); font-weight: 700;"><?php echo htmlspecialchars($conn['partner_name']); ?></h3>
            <p style="margin: 5px 0; font-size: 13px; color: var(--text-muted);">
              📧 Email: <a href="mailto:<?php echo htmlspecialchars($conn['partner_email']); ?>" style="color: var(--primary); text-decoration: none; font-weight: 600;"><?php echo htmlspecialchars($conn['partner_email']); ?></a>
            </p>
            
            <?php if (!empty($conn['partner_bio'])): ?>
              <p style="margin: 8px 0; font-size: 13px; color: var(--text-muted); font-style: italic; background: rgba(15, 23, 42, 0.02); border: 1px solid var(--border); padding: 10px; border-radius: 8px;">
                "<?php echo htmlspecialchars($conn['partner_bio']); ?>"
              </p>
            <?php endif; ?>

            <!-- Consolidated Skills List -->
            <div style="margin-top: 15px; display: flex; flex-direction: column; gap: 8px;">
              <?php if (!empty($conn['teaching'])): ?>
                <p style="margin: 0; font-size: 14px; color: var(--text-light);">
                  🎓 Skills you teach them: <strong style="color: var(--primary);"><?php echo htmlspecialchars(implode(', ', array_unique($conn['teaching']))); ?></strong>
                </p>
              <?php endif; ?>
              <?php if (!empty($conn['learning'])): ?>
                <p style="margin: 0; font-size: 14px; color: var(--text-light);">
                  📚 Skills you learn from them: <strong style="color: var(--primary-dark);"><?php echo htmlspecialchars(implode(', ', array_unique($conn['learning']))); ?></strong>
                </p>
              <?php endif; ?>
            </div>
          </div>
          
          <div style="display: flex; flex-direction: column; gap: 10px; min-width: 170px;">
            <a href="chat.php?request_id=<?php echo $conn['request_id']; ?>" class="btn-primary" style="padding: 10px 18px !important; font-size: 13px !important; border-radius: 8px !important; text-align: center; display: inline-flex; align-items: center; justify-content: center; gap: 8px; text-decoration: none; width: 100%;">
              💬 Open Chat
            </a>
            <form method="POST" action="delete_request.php" style="margin: 0;" onsubmit="return confirm('Are you sure you want to delete this connection and all associated chat history?');">
              <input type="hidden" name="request_id" value="<?php echo $conn['request_id']; ?>">
              <button type="submit" style="margin: 0; padding: 10px 18px; font-size: 13px; border-radius: 8px; background: var(--danger); color: black; width: 100%; font-weight: 600; cursor: pointer; border: none;">🗑️ Delete Swap</button>
            </form>
          </div>
        </div>

        <!-- Meeting Details (Rendered if scheduled) -->
        <?php if (!empty($conn['meeting_date'])): ?>
          <div style="margin-top: 20px; padding: 15px; background: rgba(74, 222, 128, 0.08); border-radius: 8px; border: 1px solid rgba(74, 222, 128, 0.15); margin-left: 5px;">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 12px;">
              <div>
                <p style="margin: 0; font-size: 11px; color: var(--text-muted); font-weight: 600; text-transform: uppercase;">📅 Scheduled Time</p>
                <p style="margin: 4px 0 0 0; font-size: 14px; font-weight: 600; color: var(--text);">
                  <?php echo date('M d, Y', strtotime($conn['meeting_date'])); ?> at <?php echo htmlspecialchars($conn['meeting_time']); ?>
                </p>
              </div>
              <div>
                <p style="margin: 0; font-size: 11px; color: var(--text-muted); font-weight: 600; text-transform: uppercase;">🔗 Meeting Room</p>
                <p style="margin: 4px 0 0 0; font-size: 14px;">
                  <a href="<?php echo htmlspecialchars($conn['meeting_link']); ?>" target="_blank" style="color: var(--cyan); font-weight: 600; text-decoration: none;">Join Session →</a>
                </p>
              </div>
            </div>
            <?php if (!empty($conn['notes'])): ?>
              <div style="margin-top: 10px; padding-top: 10px; border-top: 1px solid rgba(255,255,255,0.08);">
                <p style="margin: 0; font-size: 11px; color: var(--text-muted); font-weight: 600; text-transform: uppercase;">📝 Notes</p>
                <p style="margin: 4px 0 0 0; font-size: 13px; color: var(--text-light); line-height: 1.4; black-space: pre-wrap;"><?php echo htmlspecialchars($conn['notes']); ?></p>
              </div>
            <?php endif; ?>
          </div>
        <?php endif; ?>

        <!-- Mutual Swap Options (Render partner's skills to swap more) -->
        <?php 
          $partner_skills = $skill_manager->getUserSkills($partner_id);
          // Filter out skills that are already being learned/swapped
          $available_to_swap = [];
          foreach ($partner_skills as $p_skill) {
              $already_learning = false;
              foreach ($conn['learning'] as $l_skill) {
                  if (strtolower($p_skill['skill_name']) === strtolower($l_skill)) {
                      $already_learning = true;
                      break;
                  }
              }
              if (!$already_learning) {
                  $available_to_swap[] = $p_skill;
              }
          }
          if (!empty($available_to_swap)):
        ?>
          <div style="margin-top: 20px; padding: 15px; background: rgba(56, 189, 248, 0.03); border-radius: 8px; border: 1px solid var(--border); margin-left: 5px;">
            <p style="margin: 0 0 10px 0; font-size: 13px; font-weight: 600; color: var(--cyan);">🔄 Swap More: Learn other skills from <?php echo htmlspecialchars($conn['partner_name']); ?></p>
            <div style="display: flex; flex-direction: column; gap: 8px;">
              <?php foreach ($available_to_swap as $p_skill): ?>
                <div style="background: rgba(0,0,0,0.2); border: 1px solid var(--border); padding: 8px 12px; border-radius: 6px; display: flex; justify-content: space-between; align-items: center; gap: 10px; flex-wrap: wrap;">
                  <div>
                    <strong style="font-size: 13px; color: black;"><?php echo htmlspecialchars($p_skill['skill_name']); ?></strong>
                    <span style="font-size: 10px; background: var(--border); color: var(--text-muted); padding: 2px 6px; border-radius: 4px; margin-left: 5px; text-transform: capitalize; font-weight: 600;"><?php echo htmlspecialchars($p_skill['skill_level']); ?></span>
                  </div>
                  <form method="POST" action="send_request.php" style="margin: 0;">
                    <input type="hidden" name="skill_id" value="<?php echo $p_skill['id']; ?>">
                    <input type="hidden" name="receiver_id" value="<?php echo $partner_id; ?>">
                    <button type="submit" style="margin: 0; padding: 6px 12px; font-size: 11px; border-radius: 4px; background: var(--cyan); color: black; width: auto;">Request Swap</button>
                  </form>
                </div>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>
  <?php else: ?>
    <div class="empty-state" style="margin-bottom: 30px;">
      <p>🤝 No active skill swaps yet</p>
      <p style="font-size: 13px; margin-top: 10px;">Once you accept a learning request or another user accepts yours, your connection will appear here!</p>
    </div>
  <?php endif; ?>

  <hr style="margin: 40px 0; border: none; border-top: 1px solid var(--border);">

  <!-- RECEIVED PENDING REQUESTS SECTION -->
  <h3 style="margin-top: 30px; margin-bottom: 20px;">📥 Requests Received</h3>

  <?php if (!empty($incoming_pending)): ?>
    <?php foreach ($incoming_pending as $request): ?>
      <?php if ($request['status'] == 'rejected'): ?>
        <!-- REJECTED CARD (RECEIVED) -->
        <div class="request-card" style="opacity: 0.7; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px;">
          <div>
            <h4 style="margin: 0 0 8px 0;"><?php echo htmlspecialchars($request['skill_name']); ?></h4>
            <p style="margin: 5px 0; color: var(--text-muted); font-size: 14px;">
              From <strong><?php echo htmlspecialchars($request['sender_name']); ?></strong>
            </p>
            <div class="request-status status-rejected">Declined</div>
          </div>
          <form method="POST" action="delete_request.php" style="margin: 0;" onsubmit="return confirm('Delete this declined request record?');">
            <input type="hidden" name="request_id" value="<?php echo $request['id']; ?>">
            <button type="submit" style="margin: 0; padding: 8px 16px; font-size: 12px; border-radius: 6px; background: var(--danger); color: black; width: auto; font-weight: 600; cursor: pointer;">🗑️ Delete</button>
          </form>
        </div>

      <?php else: ?>
        <!-- PENDING CARD (RECEIVED) -->
        <div class="request-card">
          <div>
            <h4 style="margin: 0 0 8px 0;"><?php echo htmlspecialchars($request['skill_name']); ?></h4>
            <p style="margin: 5px 0; color: var(--text-muted); font-size: 14px;">
              From <strong><?php echo htmlspecialchars($request['sender_name']); ?></strong>
            </p>
            <div class="request-status status-pending">Pending</div>
          </div>
          <div style="margin-top: 15px; display: flex; gap: 10px;">
            <button type="button" onclick="openAcceptModal(<?php echo $request['id']; ?>)" style="flex: 1; padding: 10px; background: #4CAF50; color: black; border: none; border-radius: 6px; cursor: pointer; font-weight: 600; margin: 0;">✓ Accept</button>
            <form method="POST" action="reject_request.php" style="flex: 1; margin: 0;">
              <input type="hidden" name="request_id" value="<?php echo $request['id']; ?>">
              <button type="submit" style="width: 100%; padding: 10px; background: #F44336; color: black; border: none; border-radius: 6px; cursor: pointer; font-weight: 600; margin: 0;">✗ Reject</button>
            </form>
          </div>
        </div>
      <?php endif; ?>
    <?php endforeach; ?>
  <?php else: ?>
    <div class="empty-state">
      <p>📭 No incoming pending requests</p>
    </div>
  <?php endif; ?>

  <!-- SENT PENDING REQUESTS SECTION -->
  <h3 style="margin-top: 50px; margin-bottom: 20px;">📤 Requests Sent</h3>

  <?php if (!empty($outgoing_pending)): ?>
    <?php foreach ($outgoing_pending as $request): ?>
      <?php if ($request['status'] == 'rejected'): ?>
        <!-- REJECTED CARD (SENT) -->
        <div class="request-card" style="opacity: 0.7; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px;">
          <div>
            <h4 style="margin: 0 0 8px 0;"><?php echo htmlspecialchars($request['skill_name']); ?></h4>
            <p style="margin: 5px 0; color: var(--text-muted); font-size: 14px;">
              To <strong><?php echo htmlspecialchars($request['receiver_name']); ?></strong>
            </p>
            <div class="request-status status-rejected">Declined</div>
          </div>
          <form method="POST" action="delete_request.php" style="margin: 0;" onsubmit="return confirm('Delete this declined request record?');">
            <input type="hidden" name="request_id" value="<?php echo $request['id']; ?>">
            <button type="submit" style="margin: 0; padding: 8px 16px; font-size: 12px; border-radius: 6px; background: var(--danger); color: black; width: auto; font-weight: 600; cursor: pointer;">🗑️ Delete</button>
          </form>
        </div>

      <?php else: ?>
        <!-- PENDING CARD (SENT) -->
        <div class="request-card" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px;">
          <div>
            <h4 style="margin: 0 0 8px 0;"><?php echo htmlspecialchars($request['skill_name']); ?></h4>
            <p style="margin: 5px 0; color: var(--text-muted); font-size: 14px;">
              To <strong><?php echo htmlspecialchars($request['receiver_name']); ?></strong>
            </p>
            <div class="request-status status-pending">Awaiting Response</div>
          </div>
          <form method="POST" action="delete_request.php" style="margin: 0;" onsubmit="return confirm('Are you sure you want to cancel this pending request?');">
            <input type="hidden" name="request_id" value="<?php echo $request['id']; ?>">
            <button type="submit" style="margin: 0; padding: 8px 16px; font-size: 12px; border-radius: 6px; background: var(--danger); color: black; width: auto; font-weight: 600; cursor: pointer;">🗑️ Cancel Request</button>
          </form>
        </div>
      <?php endif; ?>
    <?php endforeach; ?>
  <?php else: ?>
    <div class="empty-state">
      <p>📭 No outgoing pending requests</p>
      <p style="font-size: 13px; margin-top: 10px;"><a href="dashboard.php" style="color: var(--cyan);">Browse skills and send requests →</a></p>
    </div>
  <?php endif; ?>

</div>

<!-- ACCEPT SCHEDULING MODAL -->
<div id="acceptModal" class="modal">
  <div class="modal-content" style="box-shadow: 0 10px 40px rgba(0, 0, 0, 0.8);">
    <div class="modal-header">
      <h2>📅 Schedule Skill Swap</h2>
      <button class="modal-close" onclick="closeAcceptModal()">&times;</button>
    </div>
    <form method="POST" action="accept_request.php">
      <input type="hidden" name="request_id" id="modal_request_id" value="">
      
      <div class="field" style="margin-bottom: 15px;">
        <label for="meeting_date" class="field-label" style="font-weight: 600;">Meeting Date</label>
        <input type="date" name="meeting_date" id="meeting_date" required>
      </div>
      
      <div class="field" style="margin-bottom: 15px;">
        <label for="meeting_time" class="field-label" style="font-weight: 600;">Meeting Time</label>
        <input type="time" name="meeting_time" id="meeting_time" required>
      </div>
      
      <div class="field" style="margin-bottom: 15px;">
        <label for="meeting_link" class="field-label" style="font-weight: 600;">Meeting Link (e.g. Google Meet, Zoom)</label>
        <input type="url" name="meeting_link" id="meeting_link" placeholder="https://meet.google.com/..." required>
      </div>
      
      <div class="field" style="margin-bottom: 15px;">
        <label for="notes" class="field-label" style="font-weight: 600;">Session Notes / Instructions</label>
        <textarea name="notes" id="notes" placeholder="Specify details, topics to cover, or instructions..." rows="4"></textarea>
      </div>
      
      <div style="display: flex; gap: 10px; margin-top: 25px;">
        <button type="button" onclick="closeAcceptModal()" style="flex: 1; background: var(--border); color: black; margin: 0; padding: 12px; border-radius: 8px;">Cancel</button>
        <button type="submit" style="flex: 1; background: var(--success); color: black; margin: 0; padding: 12px; border-radius: 8px; font-weight: 700;">Confirm & Connect</button>
      </div>
    </form>
  </div>
</div>

<script>
function openAcceptModal(requestId) {
    document.getElementById('modal_request_id').value = requestId;
    
    // Set default date to tomorrow
    const tomorrow = new Date();
    tomorrow.setDate(tomorrow.getDate() + 1);
    const dateStr = tomorrow.toISOString().substring(0, 10);
    document.getElementById('meeting_date').value = dateStr;
    
    // Set default time to 14:00 (2:00 PM)
    document.getElementById('meeting_time').value = "14:00";
    
    document.getElementById('acceptModal').classList.add('active');
}

function closeAcceptModal() {
    document.getElementById('acceptModal').classList.remove('active');
}

// Close modal if clicked outside modal content
window.onclick = function(event) {
    const modal = document.getElementById('acceptModal');
    if (event.target == modal) {
        closeAcceptModal();
    }
}
</script>

</body>
</html>