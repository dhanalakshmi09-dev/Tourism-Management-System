-- Create database
CREATE DATABASE IF NOT EXISTS tourism_db;
USE tourism_db;

-- Create packages table
CREATE TABLE IF NOT EXISTS packages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    package_name VARCHAR(255) NOT NULL,
    destination VARCHAR(255) NOT NULL,
    duration VARCHAR(100) NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    description TEXT,
    image_url VARCHAR(500),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Create users table
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    phone VARCHAR(20),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Create bookings table
CREATE TABLE IF NOT EXISTS bookings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    package_id INT NOT NULL,
    male_passengers INT NOT NULL DEFAULT 0,
    female_passengers INT NOT NULL DEFAULT 0,
    children_passengers INT NOT NULL DEFAULT 0,
    total_passengers INT NOT NULL,
    total_amount DECIMAL(10,2) NOT NULL,
    booking_date DATE NOT NULL,
    special_requests TEXT,
    status ENUM('pending', 'confirmed', 'cancelled') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (package_id) REFERENCES packages(id) ON DELETE CASCADE
);

-- Insert sample data
INSERT INTO packages (package_name, destination, duration, price, description, image_url) VALUES
('Goa Beach Paradise', 'Goa, India', '5 Days 4 Nights', 15000.00, 'Enjoy the beautiful beaches of Goa with luxury accommodation and water sports activities.', 'https://via.placeholder.com/400x300?text=Goa+Beach'),
('Kerala Backwaters', 'Kerala, India', '7 Days 6 Nights', 25000.00, 'Experience the serene backwaters of Kerala with houseboat stay and Ayurvedic treatments.', 'https://via.placeholder.com/400x300?text=Kerala+Backwaters'),
('Rajasthan Royal Tour', 'Rajasthan, India', '10 Days 9 Nights', 35000.00, 'Explore the royal palaces and forts of Rajasthan with cultural performances and camel safari.', 'https://via.placeholder.com/400x300?text=Rajasthan+Royal');
