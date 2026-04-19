-- Library Fine Calculator Database Schema
-- Run this file once to set up the database

CREATE DATABASE IF NOT EXISTS library_db;
USE library_db;

-- Members table
CREATE TABLE IF NOT EXISTS members (
    id INT AUTO_INCREMENT PRIMARY KEY,
    member_id VARCHAR(20) UNIQUE NOT NULL,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100),
    phone VARCHAR(15),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Books table
CREATE TABLE IF NOT EXISTS books (
    id INT AUTO_INCREMENT PRIMARY KEY,
    book_id VARCHAR(20) UNIQUE NOT NULL,
    title VARCHAR(200) NOT NULL,
    author VARCHAR(100) NOT NULL,
    category VARCHAR(50),
    total_copies INT DEFAULT 1,
    available_copies INT DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Book issues table
CREATE TABLE IF NOT EXISTS issues (
    id INT AUTO_INCREMENT PRIMARY KEY,
    issue_code VARCHAR(30) UNIQUE NOT NULL,
    book_id VARCHAR(20) NOT NULL,
    member_id VARCHAR(20) NOT NULL,
    issue_date DATE NOT NULL,
    due_date DATE NOT NULL,
    return_date DATE DEFAULT NULL,
    days_overdue INT DEFAULT 0,
    fine_amount DECIMAL(10,2) DEFAULT 0.00,
    fine_paid TINYINT(1) DEFAULT 0,
    status ENUM('issued','returned','overdue') DEFAULT 'issued',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (book_id) REFERENCES books(book_id),
    FOREIGN KEY (member_id) REFERENCES members(member_id)
);

-- Sample Members
INSERT IGNORE INTO members (member_id, name, email, phone) VALUES
('MEM001', 'Aarav Sharma', 'aarav@example.com', '9876543210'),
('MEM002', 'Priya Patel', 'priya@example.com', '9876543211'),
('MEM003', 'Rohit Verma', 'rohit@example.com', '9876543212'),
('MEM004', 'Sneha Gupta', 'sneha@example.com', '9876543213'),
('MEM005', 'Kiran Mehta', 'kiran@example.com', '9876543214');

-- Sample Books
INSERT IGNORE INTO books (book_id, title, author, category, total_copies, available_copies) VALUES
('BK001', 'The Alchemist', 'Paulo Coelho', 'Fiction', 3, 2),
('BK002', 'Sapiens', 'Yuval Noah Harari', 'Non-Fiction', 2, 1),
('BK003', 'Clean Code', 'Robert C. Martin', 'Technology', 4, 3),
('BK004', 'Atomic Habits', 'James Clear', 'Self-Help', 3, 2),
('BK005', 'Wings of Fire', 'A.P.J. Abdul Kalam', 'Biography', 5, 4),
('BK006', 'Data Structures', 'Ellis Horowitz', 'Technology', 6, 5),
('BK007', 'Rich Dad Poor Dad', 'Robert Kiyosaki', 'Finance', 2, 1),
('BK008', 'The Great Gatsby', 'F. Scott Fitzgerald', 'Fiction', 3, 3);
