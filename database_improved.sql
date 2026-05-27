-- SkillSwap Database Schema with Improvements
-- This file includes indexes, new tables, and optimizations

DROP DATABASE IF EXISTS skillswap;
CREATE DATABASE skillswap;
USE skillswap;

-- Users Table
CREATE TABLE users(
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    bio TEXT,
    avatar VARCHAR(255),
    total_rating DECIMAL(3,2) DEFAULT 0,
    rating_count INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_email (email),
    INDEX idx_created_at (created_at)
);

-- Categories Table
CREATE TABLE categories(
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) UNIQUE NOT NULL,
    description TEXT,
    icon VARCHAR(50),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_name (name)
);

-- Skills Table
CREATE TABLE skills(
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    skill_name VARCHAR(100) NOT NULL,
    description TEXT,
    category_id INT,
    skill_level VARCHAR(20) DEFAULT 'intermediate',
    session_datetime DATETIME,
    duration INT,
    meeting_link VARCHAR(255),
    notes_file VARCHAR(255),
    is_active BOOLEAN DEFAULT TRUE,
    view_count INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL,
    INDEX idx_user_id (user_id),
    INDEX idx_skill_name (skill_name),
    INDEX idx_category_id (category_id),
    INDEX idx_is_active (is_active),
    FULLTEXT INDEX ft_search (skill_name, description)
);

-- Requests Table
CREATE TABLE requests(
    id INT AUTO_INCREMENT PRIMARY KEY,
    sender_id INT NOT NULL,
    receiver_id INT NOT NULL,
    skill_id INT,
    skill VARCHAR(100),
    status VARCHAR(20) DEFAULT 'pending',
    meeting_date DATE,
    meeting_time VARCHAR(20),
    meeting_link VARCHAR(255),
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (receiver_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (skill_id) REFERENCES skills(id) ON DELETE SET NULL,
    INDEX idx_sender_id (sender_id),
    INDEX idx_receiver_id (receiver_id),
    INDEX idx_status (status),
    INDEX idx_created_at (created_at)
);

-- Ratings Table
CREATE TABLE ratings(
    id INT AUTO_INCREMENT PRIMARY KEY,
    rater_id INT NOT NULL,
    ratee_id INT NOT NULL,
    skill_id INT,
    request_id INT,
    rating INT CHECK(rating >= 1 AND rating <= 5),
    review TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (rater_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (ratee_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (skill_id) REFERENCES skills(id) ON DELETE SET NULL,
    FOREIGN KEY (request_id) REFERENCES requests(id) ON DELETE SET NULL,
    INDEX idx_ratee_id (ratee_id),
    INDEX idx_rater_id (rater_id),
    UNIQUE KEY unique_rating (rater_id, ratee_id, request_id)
);

-- Notifications Table
CREATE TABLE notifications(
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    type VARCHAR(50),
    title VARCHAR(200),
    message TEXT,
    related_id INT,
    related_type VARCHAR(50),
    is_read BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_is_read (is_read),
    INDEX idx_created_at (created_at)
);

-- Messages Table
CREATE TABLE messages(
    id INT AUTO_INCREMENT PRIMARY KEY,
    request_id INT NOT NULL,
    sender_id INT NOT NULL,
    message TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (request_id) REFERENCES requests(id) ON DELETE CASCADE,
    FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_request_id (request_id),
    INDEX idx_sender_id (sender_id),
    INDEX idx_created_at (created_at)
);

-- Insert default categories
INSERT INTO categories (name, description, icon) VALUES
('Programming', 'Web, Mobile, Software Development', '💻'),
('Design', 'UI/UX, Graphic Design, Web Design', '🎨'),
('Languages', 'Foreign Languages, Communication', '🌍'),
('Business', 'Marketing, Sales, Entrepreneurship', '📊'),
('Music', 'Instruments, Singing, Production', '🎵'),
('Fitness', 'Exercise, Yoga, Sports Training', '💪'),
('Art', 'Painting, Sculpture, Drawing', '🖌️'),
('Photography', 'Photo Editing, Composition, Lighting', '📸'),
('Cooking', 'Recipes, Techniques, Nutrition', '👨‍🍳'),
('Writing', 'Content Writing, Fiction, Editing', '✍️'),
('Other', 'Miscellaneous Skills', '⭐');
