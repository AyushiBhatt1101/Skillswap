<?php
session_start();
include_once "config/Database.php";
include_once "classes/Request.php";
include_once "classes/User.php";
include_once "classes/Notification.php";

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.html");
    exit;
}

$current_user_id = $_SESSION['user_id'];
$request_id = isset($_GET['request_id']) ? intval($_GET['request_id']) : 0;

if (!$request_id) {
    header("Location: requests.php?error=Invalid request ID");
    exit;
}

// Initialize database and request manager
$db = new Database();
$request_handler = new Request($db);
$user_manager = new User($db);
$notification_manager = new Notification($db);

// Get request details
$request = $request_handler->getRequestById($request_id);

if (!$request) {
    header("Location: requests.php?error=Connection not found");
    exit;
}

// Verify user is authorized (must be sender or receiver)
if ($current_user_id != $request['sender_id'] && $current_user_id != $request['receiver_id']) {
    header("Location: requests.php?error=Unauthorized access");
    exit;
}

// Verify connection is accepted
if ($request['status'] !== 'accepted') {
    header("Location: requests.php?error=Connection must be accepted before chatting");
    exit;
}

// Check if there is an older accepted request between the same two users to avoid duplicate chat rooms
$first_stmt = $db->getConnection()->prepare(
    "SELECT id FROM requests 
     WHERE ((sender_id = ? AND receiver_id = ?) OR (sender_id = ? AND receiver_id = ?)) 
       AND status = 'accepted' 
     ORDER BY id ASC LIMIT 1"
);
$first_stmt->bind_param("iiii", $request['sender_id'], $request['receiver_id'], $request['receiver_id'], $request['sender_id']);
$first_stmt->execute();
$first_result = $first_stmt->get_result();
if ($first_row = $first_result->fetch_assoc()) {
    $first_accepted_id = $first_row['id'];
    if ($request_id != $first_accepted_id) {
        $first_stmt->close();
        header("Location: chat.php?request_id=" . $first_accepted_id);
        exit;
    }
}
$first_stmt->close();

// Identify partner details
$partner_id = ($current_user_id == $request['sender_id']) ? $request['receiver_id'] : $request['sender_id'];
$partner = $user_manager->getUserById($partner_id);

if (!$partner) {
    header("Location: requests.php?error=Partner profile not found");
    exit;
}

// Fetch unread notification count
$unread_notification_count = $notification_manager->getUnreadCount($current_user_id);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Chat with <?php echo htmlspecialchars($partner['name']); ?> — SkillSwap</title>
<link rel="stylesheet" href="style.css">
<script src="theme.js"></script>
<style>
  .chat-layout {
    display: grid;
    grid-template-columns: 320px 1fr;
    gap: 25px;
    height: calc(100vh - 160px);
    margin-top: 20px;
  }
  .chat-sidebar {
    background: var(--card-bg);
    border: 1px solid var(--border);
    border-radius: 12px;
    padding: 24px;
    display: flex;
    flex-direction: column;
    gap: 20px;
    overflow-y: auto;
  }
  .chat-main {
    background: var(--card-bg);
    border: 1px solid var(--border);
    border-radius: 12px;
    display: flex;
    flex-direction: column;
    height: 100%;
    overflow: hidden;
  }
  .chat-header {
    padding: 20px 24px;
    border-bottom: 1px solid var(--border);
    display: flex;
    align-items: center;
    justify-content: space-between;
  }
  .chat-messages {
    flex: 1;
    padding: 24px;
    overflow-y: auto;
    display: flex;
    flex-direction: column;
    gap: 15px;
    background: rgba(0, 0, 0, 0.2);
  }
  .message-bubble {
    max-width: 70%;
    padding: 12px 18px;
    border-radius: 16px;
    font-size: 14px;
    line-height: 1.5;
    word-wrap: break-word;
    position: relative;
  }
  .message-me {
    background: linear-gradient(to right, var(--cyan), var(--secondary));
    color: black;
    align-self: flex-end;
    border-bottom-right-radius: 4px;
  }
  .message-them {
    background: var(--border);
    color: black;
    align-self: flex-start;
    border-bottom-left-radius: 4px;
  }
  .message-time {
    font-size: 10px;
    color: var(--text-muted);
    margin-top: 4px;
    display: block;
    text-align: right;
  }
  .message-me .message-time {
    color: rgba(0, 0, 0, 0.6);
  }
  .chat-input-area {
    padding: 20px 24px;
    border-top: 1px solid var(--border);
    background: var(--card-bg);
  }
  .chat-input-form {
    display: flex;
    gap: 12px;
  }
  .chat-input-form input {
    flex: 1;
    border: 1px solid var(--border);
    background: var(--dark-bg);
    border-radius: 10px;
    padding: 14px;
    font-size: 14px;
  }
  .chat-input-form button {
    width: auto;
    margin-top: 0;
    padding: 0 24px;
    border-radius: 10px;
  }
  
  /* Scrollbar styling */
  .chat-messages::-webkit-scrollbar,
  .chat-sidebar::-webkit-scrollbar {
    width: 6px;
  }
  .chat-messages::-webkit-scrollbar-track,
  .chat-sidebar::-webkit-scrollbar-track {
    background: rgba(0,0,0,0.1);
  }
  .chat-messages::-webkit-scrollbar-thumb,
  .chat-sidebar::-webkit-scrollbar-thumb {
    background: var(--border);
    border-radius: 3px;
  }
  
  @media(max-width: 900px) {
    .chat-layout {
      grid-template-columns: 1fr;
      height: auto;
    }
    .chat-sidebar {
      height: auto;
    }
    .chat-main {
      height: 600px;
    }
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
  <div style="display: flex; align-items: center; gap: 15px; margin-bottom: 10px;">
    <a href="requests.php" style="color: var(--cyan); text-decoration: none; font-weight: 600;">← Back to Requests</a>
  </div>

  <div class="chat-layout">
    
    <!-- SIDEBAR: PARTNER INFO AND SESSION INFO -->
    <div class="chat-sidebar">
      <div>
        <h3 style="color: var(--cyan); margin-bottom: 15px; font-size: 18px;">👤 Partner Info</h3>
        <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 15px;">
          <div style="width: 50px; height: 50px; border-radius: 50%; background: var(--border); display: flex; align-items: center; justify-content: center; font-size: 24px; border: 2px solid var(--cyan);">
            <?php echo strtoupper(substr($partner['name'], 0, 1)); ?>
          </div>
          <div>
            <h4 style="margin: 0; color: black;"><?php echo htmlspecialchars($partner['name']); ?></h4>
            <p style="margin: 3px 0 0 0; font-size: 12px; color: var(--text-muted);">📧 <?php echo htmlspecialchars($partner['email']); ?></p>
          </div>
        </div>
        <?php if (!empty($partner['bio'])): ?>
          <p style="font-size: 13px; color: var(--text-light); line-height: 1.4; background: rgba(0,0,0,0.2); padding: 12px; border-radius: 8px; font-style: italic;">
            "<?php echo htmlspecialchars($partner['bio']); ?>"
          </p>
        <?php endif; ?>
      </div>

      <hr style="border: none; border-top: 1px solid var(--border); margin: 5px 0;">

      <div>
        <h3 style="color: var(--success); margin-bottom: 15px; font-size: 18px;">📅 Scheduled Session</h3>
        <div style="display: flex; flex-direction: column; gap: 12px; background: rgba(74, 222, 128, 0.05); padding: 15px; border-radius: 8px; border: 1px solid rgba(74, 222, 128, 0.1);">
          <div>
            <span style="font-size: 11px; color: var(--text-muted); font-weight: 600; text-transform: uppercase; display: block;">Topic</span>
            <span style="font-size: 14px; font-weight: 600; color: black;"><?php echo htmlspecialchars($request['skill']); ?></span>
          </div>
          <div>
            <span style="font-size: 11px; color: var(--text-muted); font-weight: 600; text-transform: uppercase; display: block;">Date & Time</span>
            <span style="font-size: 14px; font-weight: 600; color: black;">📅 <?php echo date('M d, Y', strtotime($request['meeting_date'])); ?> at <?php echo htmlspecialchars($request['meeting_time']); ?></span>
          </div>
          <div>
            <span style="font-size: 11px; color: var(--text-muted); font-weight: 600; text-transform: uppercase; display: block;">Meeting Link</span>
            <a href="<?php echo htmlspecialchars($request['meeting_link']); ?>" target="_blank" style="font-size: 13px; color: var(--cyan); font-weight: 600; text-decoration: none; display: inline-block; margin-top: 2px;">🔗 Join Live Room →</a>
          </div>
        </div>
      </div>
    </div>

    <!-- MAIN CHAT INTERFACE -->
    <div class="chat-main">
      
      <!-- CHAT HEADER -->
      <div class="chat-header">
        <div>
          <h3 style="margin: 0; font-size: 18px; color: black; display: flex; align-items: center; gap: 8px;">
            <span>💬 Chatting with <?php echo htmlspecialchars($partner['name']); ?></span>
          </h3>
          <span style="font-size: 12px; color: var(--text-muted);">Skill Exchange regarding: <b><?php echo htmlspecialchars($request['skill']); ?></b></span>
        </div>
      </div>

      <!-- CHAT MESSAGES FEED -->
      <div class="chat-messages" id="chatMessages">
        <!-- Messages loaded dynamically via JS -->
        <div style="text-align: center; color: var(--text-muted); font-size: 13px; margin: auto;">Loading messages...</div>
      </div>

      <!-- CHAT INPUT AREA -->
      <div class="chat-input-area">
        <form class="chat-input-form" id="chatInputForm" onsubmit="event.preventDefault(); sendMessage();">
          <input type="hidden" id="requestId" value="<?php echo $request['id']; ?>">
          <input type="text" id="messageInput" placeholder="Type a message..." autocomplete="off" required>
          <button type="submit" id="sendBtn">Send ⚡</button>
        </form>
      </div>

    </div>

  </div>
</div>

<script>
const requestId = document.getElementById('requestId').value;
const chatMessages = document.getElementById('chatMessages');
const messageInput = document.getElementById('messageInput');
const sendBtn = document.getElementById('sendBtn');

let lastMessageCount = 0;

// Scroll chat feed to the bottom
function scrollToBottom() {
    chatMessages.scrollTop = chatMessages.scrollHeight;
}

// Fetch messages from AJAX endpoint
function loadMessages() {
    fetch(`get_messages_ajax.php?request_id=${requestId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                if (data.messages.length === 0) {
                    chatMessages.innerHTML = `
                        <div style="text-align: center; color: var(--text-muted); font-size: 13px; margin: auto; max-width: 250px;">
                            👋 Say hello to ${encodeHTML("<?php echo htmlspecialchars($partner['name']); ?>")}! 
                            <p style="font-size: 11px; margin-top: 5px;">Use this space to coordinate your skill swap session details.</p>
                        </div>
                    `;
                    return;
                }

                let html = '';
                data.messages.forEach(msg => {
                    const bubbleClass = msg.is_me ? 'message-me' : 'message-them';
                    const displayName = msg.is_me ? 'You' : msg.sender_name;
                    html += `
                        <div class="message-bubble ${bubbleClass}">
                            <div style="font-weight: 600; font-size: 11px; margin-bottom: 2px; opacity: 0.8;">
                                ${displayName}
                            </div>
                            <div>${msg.message}</div>
                            <span class="message-time">${msg.created_at}</span>
                        </div>
                    `;
                });

                chatMessages.innerHTML = html;

                // Scroll to bottom if new messages arrived
                if (data.messages.length > lastMessageCount) {
                    scrollToBottom();
                    lastMessageCount = data.messages.length;
                }
            } else {
                console.error("Failed to load messages:", data.message);
            }
        })
        .catch(err => console.error("Error fetching messages:", err));
}

// Send a message via AJAX
function sendMessage() {
    const message = messageInput.value.trim();
    if (!message) return;

    // Disable input and button temporarily
    messageInput.disabled = true;
    sendBtn.disabled = true;

    const formData = new FormData();
    formData.append('request_id', requestId);
    formData.append('message', message);

    fetch('send_message_ajax.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            messageInput.value = '';
            loadMessages();
        } else {
            alert(data.message || 'Error sending message');
        }
    })
    .catch(err => {
        console.error("Error sending message:", err);
        alert('Error sending message. Please try again.');
    })
    .finally(() => {
        // Re-enable inputs
        messageInput.disabled = false;
        sendBtn.disabled = false;
        messageInput.focus();
    });
}

// Helper to escape HTML to prevent XSS in client-rendered user strings
function encodeHTML(str) {
    return str.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#039;');
}

// Initial load
loadMessages();

// Refresh messages every 3 seconds
const pollInterval = setInterval(loadMessages, 3000);

// Clear interval on unload
window.onbeforeunload = function() {
    clearInterval(pollInterval);
};
</script>

</body>
</html>
