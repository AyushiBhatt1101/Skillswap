
# SkillSwap - Premium Skill Exchange Platform

A modern, highly visual web application that allows users to share skills, discover learning opportunities, schedule swap sessions, and connect directly with members in their community. Built with standard PHP, MySQL, HTML, and rich vanilla CSS/JavaScript in a beautiful modern dark theme with cyan and indigo accents.

---

## ✨ Key Features

### 🔐 Secure Authentication
- **User Authentication** - Secure signup and login with standard session management.
- **Password Security** - Dynamic password hashing and validation via PHP `password_hash()` and `password_verify()`.

### 🎓 Advanced Skill Discovery & Search
- **Search-First Discovery** - The dashboard keeps search results clean, query-activated, and lightweight.
- **Category Filtering & Search** - Easily query skills by category, title, description, or username.
- **"No Skills Match" Alert** - Dynamic themed placeholder cards when no results are found.

### 🤝 Skill Swap Requests & Auto-Accept
- **Scheduling on Acceptance** - When accepting a learning request, host users select session date, time, and copy virtual room links (Zoom, Google Meet, etc.).
- **Auto-Accepted Swaps** - If a connection already exists between two users, any subsequent swap request between them is **automatically approved** and inherits the existing session details, keeping their communication cohesive.
- **Unified Swaps Panel** - Merges multiple teaching and learning items between the same two users into a single, clean visual connection card with mutual swap suggestions.

### 💬 Live Direct Chat System
- **Real-Time direct messaging** (`chat.php`) directly embedded inside connection contexts.
- **Automatic Polling** - Uses robust 3-second AJAX pooling to deliver new messages instantly without full-page reloads.
- **Smart Conversation Routing** - Auto-identifies and groups all messages under their first established connection to avoid duplicate chat rooms.
- **Visual Bubbles** - Aligns bubbles cleanly, showing "You" for your own messages to eliminate name confusion.

### 📤 Premium Visual File Upload
- **Drag & Drop Upload Zone** - A beautiful glassmorphic drag-and-drop interface (`profile.php`) replacing generic invisible file buttons.
- **Visual File Selection** - Supports dragging or browsing files with visual border highlights and prints selected filenames instantly.

### 🔔 Integrated Notification Center
- **Real-Time Notifications** - Automatic user triggers upon receiving skill requests, connection acceptances, and direct messages.
- **Individual Alert Controls** - Supports marking items as read or permanently deleting notifications securely.

---

## 📁 Codebase Directory Layout

```
SkillSwap/
├── classes/
│   ├── Message.php            # Message class handling direct chats
│   ├── Notification.php       # Notification center backend controller
│   ├── Request.php            # Handles exchange requests and schedule bindings
│   ├── Skill.php              # Skill management and deletion cascades
│   └── User.php               # Account signup, logins, and profile lookups
├── config/
│   └── Database.php           # Secure MySQLi PDO database driver
├── includes/
│   └── helpers.php            # Universal date, time-ago, and string helper functions
├── uploads/                   # Writable directory for uploaded skill resources
├── style.css                  # Modern dark glassmorphism stylesheet
├── index.html                 # Platform landing page
├── login.html / signup.html   # Access gateway forms
├── login.php / signup.php     # Gateway controllers
├── logout.php                 # Secure session terminators
├── dashboard.php              # Interactive dashboard with discover search & feeds
├── profile.php                # visual skill posting panel & file uploader
├── requests.php               # Connection panels & scheduler modals
├── chat.php                   # Direct chat workspace
├── notifications.php          # Notification alerts panel
├── delete_skill.php           # Cascading skill remover
├── delete_request.php         # Connection canceller
├── send_request.php           # Dynamic swap request handler
├── send_message_ajax.php      # AJAX posting controller
└── get_messages_ajax.php      # AJAX dynamic poller
```

---

## 🗄️ Database Tables Schema

### Users Table
```sql
CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(100) UNIQUE NOT NULL,
  password VARCHAR(255) NOT NULL,
  bio TEXT DEFAULT NULL,
  avatar VARCHAR(255) DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
```

### Skills Table
```sql
CREATE TABLE skills (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  skill_name VARCHAR(100) NOT NULL,
  description TEXT DEFAULT NULL,
  category_id INT DEFAULT NULL,
  skill_level VARCHAR(50) DEFAULT 'intermediate',
  session_datetime DATETIME DEFAULT NULL,
  duration INT DEFAULT 60,
  meeting_link VARCHAR(255) DEFAULT NULL,
  notes_file VARCHAR(255) DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
```

### Requests Table
```sql
CREATE TABLE requests (
  id INT AUTO_INCREMENT PRIMARY KEY,
  sender_id INT NOT NULL,
  receiver_id INT NOT NULL,
  skill_id INT DEFAULT NULL,
  skill VARCHAR(100) NOT NULL,
  status VARCHAR(20) DEFAULT 'pending',
  meeting_date DATE DEFAULT NULL,
  meeting_time VARCHAR(20) DEFAULT NULL,
  meeting_link VARCHAR(255) DEFAULT NULL,
  notes TEXT DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (receiver_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (skill_id) REFERENCES skills(id) ON DELETE SET NULL
);
```

### Messages Table
```sql
CREATE TABLE messages (
  id INT AUTO_INCREMENT PRIMARY KEY,
  request_id INT NOT NULL,
  sender_id INT NOT NULL,
  message TEXT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (request_id) REFERENCES requests(id) ON DELETE CASCADE,
  FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE
);
```

### Notifications Table
```sql
CREATE TABLE notifications (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  type VARCHAR(50) NOT NULL,
  title VARCHAR(255) NOT NULL,
  message TEXT NOT NULL,
  related_id INT DEFAULT NULL,
  related_type VARCHAR(50) DEFAULT NULL,
  is_read TINYINT(1) DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
```

---

## 🚀 Setup Instructions

1. **Clone the project** to your web server root directory (e.g. `C:\xampp\htdocs\SkillSwap`).
2. **Create the database** in phpMyAdmin named `skillswap` and import the schema SQL file.
3. **Configure Database credentials** in `config/Database.php`.
4. Ensure the `uploads/` folder is created and has write permissions.
5. **Start your Apache and MySQL servers** via XAMPP and navigate to `http://localhost/SkillSwap`!

---

**Happy Skill Swapping! **
