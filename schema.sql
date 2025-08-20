
CREATE DATABASE IF NOT EXISTS blog7_api CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE blog7_api;

CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(160) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('admin','viewer') NOT NULL DEFAULT 'viewer',
  created_at DATETIME NOT NULL
);

CREATE TABLE IF NOT EXISTS posts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(255) NOT NULL,
  content TEXT NOT NULL,
  user_id INT NOT NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS comments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  post_id INT NOT NULL,
  user_id INT NOT NULL,
  body TEXT NOT NULL,
  created_at DATETIME NOT NULL,
  FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS likes (
  post_id INT NOT NULL,
  user_id INT NOT NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (post_id, user_id),
  FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Seed users (password for both: Admin@123)(#just for store directly )
INSERT INTO users (name,email,password_hash,role,created_at) VALUES
('Admin','admin@example.com','$2y$10$6r4r8m2I2q0Ff2gQ1o9u3uJ5WgqN7qJ5b4y9c3pOQyS8c5mG7v0eS','admin',NOW())
ON DUPLICATE KEY UPDATE email=email;

INSERT INTO users (name,email,password_hash,role,created_at) VALUES
('Jane','jane@example.com','$2y$10$6r4r8m2I2q0Ff2gQ1o9u3uJ5WgqN7qJ5b4y9c3pOQyS8c5mG7v0eS','viewer',NOW())
ON DUPLICATE KEY UPDATE email=email;

-- Resolve user ids
SET @admin_id = (SELECT id FROM users WHERE email='admin@example.com');
SET @jane_id  = (SELECT id FROM users WHERE email='jane@example.com');

-- Seed posts
INSERT INTO posts (title,content,user_id,created_at,updated_at) VALUES
('Welcome to Task 7','This is a seeded post created by Admin. Enjoy the API!', @admin_id, NOW(), NOW()),
('Second Post','Hello from Jane! This is another seeded post.', @jane_id, NOW(), NOW())
;

-- Seed comments 
INSERT INTO comments (post_id,user_id,body,created_at) VALUES
(1, @jane_id, 'Nice intro, thanks!', NOW()),
(2, @admin_id, 'Great to have you here, Jane!', NOW());

-- Seed likes
INSERT IGNORE INTO likes (post_id,user_id,created_at) VALUES
(1, @jane_id, NOW()),
(2, @admin_id, NOW());
