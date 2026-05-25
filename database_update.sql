-- Additional modifications for the Dashboard features

USE cereals_system;

-- Add a default address column to the users table
ALTER TABLE users ADD COLUMN IF NOT EXISTS address TEXT AFTER phone;

-- Create an Inquiries table for customer support tracking
CREATE TABLE IF NOT EXISTS inquiries (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    subject VARCHAR(150) NOT NULL,
    message TEXT NOT NULL,
    status ENUM('pending', 'answered', 'closed') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
