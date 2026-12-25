-- Run this file once in phpMyAdmin (Import tab) or the MySQL console.
CREATE DATABASE IF NOT EXISTS it_complaints CHARACTER SET utf8mb4;
USE it_complaints;

CREATE TABLE IF NOT EXISTS complaints (
    id INT AUTO_INCREMENT PRIMARY KEY,
    employee_name VARCHAR(100) NOT NULL,
    department VARCHAR(50) NOT NULL,
    issue VARCHAR(255) NOT NULL,
    priority ENUM('High', 'Medium', 'Low') NOT NULL DEFAULT 'Medium',
    status ENUM('Open', 'In Progress', 'Resolved') NOT NULL DEFAULT 'Open',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO complaints (employee_name, department, issue, priority, status) VALUES
('Rahul Sharma', 'Accounts', 'Printer not responding', 'Medium', 'Open'),
('Aman Verma', 'HR', 'Wi-Fi keeps disconnecting', 'High', 'In Progress');
