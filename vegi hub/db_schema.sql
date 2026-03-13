-- =============================================
-- Vegi Hub Database Schema
-- =============================================
-- Import this file into a database you already created from your hosting panel.
-- Shared hosts like InfinityFree usually do not allow CREATE DATABASE / USE here.

-- =============================================
-- Users Table
-- =============================================
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    mobile VARCHAR(15) NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'seller', 'buyer') NOT NULL DEFAULT 'buyer',
    address TEXT,
    pincode VARCHAR(10),
    latitude DECIMAL(10, 8) DEFAULT NULL,
    longitude DECIMAL(11, 8) DEFAULT NULL,
    profile_photo_url TEXT DEFAULT NULL,
    is_verified TINYINT(1) DEFAULT 0,
    verification_code VARCHAR(10) DEFAULT NULL,
    verification_token VARCHAR(255) DEFAULT NULL,
    reset_token VARCHAR(255) DEFAULT NULL,
    reset_token_expiry DATETIME DEFAULT NULL,
    is_banned TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =============================================
-- Products Table
-- =============================================
CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    seller_id INT NOT NULL,
    name VARCHAR(255) NOT NULL,
    description TEXT,
    price DECIMAL(10, 2) NOT NULL,
    unit VARCHAR(20) DEFAULT 'kg',
    stock INT DEFAULT 0,
    category VARCHAR(100),
    image_url TEXT,
    is_organic TINYINT(1) DEFAULT 0,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (seller_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =============================================
-- Cart Table
-- =============================================
CREATE TABLE IF NOT EXISTS cart (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    UNIQUE KEY unique_cart_item (user_id, product_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =============================================
-- Orders Table
-- =============================================
CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    total_amount DECIMAL(10, 2) NOT NULL,
    shipping_amount DECIMAL(10, 2) DEFAULT 0.00,
    tax_amount DECIMAL(10, 2) DEFAULT 0.00,
    status ENUM('pending', 'paid', 'processing', 'shipped', 'delivered', 'cancelled') DEFAULT 'pending',
    payment_method VARCHAR(50) DEFAULT 'razorpay',
    razorpay_order_id VARCHAR(255) DEFAULT NULL,
    razorpay_payment_id VARCHAR(255) DEFAULT NULL,
    razorpay_signature VARCHAR(255) DEFAULT NULL,
    shipping_address TEXT,
    shipping_city VARCHAR(100),
    shipping_pincode VARCHAR(10),
    order_notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =============================================
-- Order Items Table
-- =============================================
CREATE TABLE IF NOT EXISTS order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    seller_id INT NOT NULL,
    quantity INT NOT NULL,
    price DECIMAL(10, 2) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    FOREIGN KEY (seller_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =============================================
-- Contact Messages Table
-- =============================================
CREATE TABLE IF NOT EXISTS contact_messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL,
    subject VARCHAR(255),
    message TEXT NOT NULL,
    is_read TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =============================================
-- Seed Users
-- =============================================
-- Passwords: Admin@123 for admin, Welcome@123 for others
-- These are bcrypt hashes

INSERT INTO users (first_name, last_name, email, mobile, password, role, address, pincode, latitude, longitude, is_verified) VALUES
('Rudra', 'Nahak', 'rudranahak1000@gmail.com', '9876543210', '$2y$10$aAfdBo9khgSIW/HGBFRq5uLiSachZH.i8Dy8aij0PWHREpXGininG', 'admin', 'Bhubaneswar, Odisha', '751001', 20.2961, 85.8245, 1),
('Nandan', 'Nahak', 'rudranahak598@gmail.com', '9876543211', '$2y$10$TWedjUp6PCBg27dpJJWkpunB6IDWuypqybU9K6yE7UVeCoaVAnpQy', 'seller', 'Cuttack, Odisha', '753001', 20.4625, 85.8830, 1),
('Chandan', 'Nahak', 'rudranahak796@gmail.com', '9876543212', '$2y$10$w3Dln5ncMc0iUtCtEPsxb.dNelMk8rU6hCEcjv1Nt6r9rU6lVtBuq', 'buyer', 'Berhampur, Odisha', '760001', 19.3150, 84.7941, 1),
('Ayush', 'Nahak', 'gamer94.official@gmail.com', '9876543213', '$2y$10$w3Dln5ncMc0iUtCtEPsxb.dNelMk8rU6hCEcjv1Nt6r9rU6lVtBuq', 'buyer', 'Puri, Odisha', '752001', 19.8135, 85.8312, 1);

-- =============================================
-- Seed Products (Seller ID = 2, i.e. Nandan Nahak)
-- =============================================
INSERT INTO products (seller_id, name, description, price, unit, stock, category, image_url, is_organic) VALUES
(2, 'Fresh Tomatoes', 'Juicy, vine-ripened red tomatoes perfect for salads, curries, and sauces. Locally grown and hand-picked.', 40.00, 'kg', 150, 'Fruity Vegetables', 'https://images.unsplash.com/photo-1546470427-0d4db154ceb8?w=400&q=80', 1),
(2, 'Green Spinach', 'Fresh organic palak leaves, rich in iron and vitamins. Perfect for palak paneer, smoothies, and salads.', 30.00, 'bunch', 100, 'Leafy Greens', 'https://images.unsplash.com/photo-1576045057995-568f588f82fb?w=400&q=80', 1),
(2, 'Potato', 'Premium quality aloo, ideal for curries, fries, and snacks. A kitchen staple for every Indian household.', 25.00, 'kg', 500, 'Root Vegetables', 'https://images.unsplash.com/photo-1518977676601-b53f82ber630?w=400&q=80', 0),
(2, 'Onion', 'Fresh red onions with strong flavor. Essential for every Indian dish — curries, salads, and chutneys.', 35.00, 'kg', 400, 'Root Vegetables', 'https://images.unsplash.com/photo-1618512496248-a07fe83aa8cb?w=400&q=80', 0),
(2, 'Carrot', 'Sweet and crunchy orange carrots. Great for gajar ka halwa, salads, juices, and cooking.', 45.00, 'kg', 200, 'Root Vegetables', 'https://images.unsplash.com/photo-1598170845058-32b9d6a5da37?w=400&q=80', 1),
(2, 'Broccoli', 'Farm-fresh broccoli florets, packed with nutrients. Perfect for stir-fry, soups, and healthy meals.', 80.00, 'kg', 80, 'Cruciferous', 'https://images.unsplash.com/photo-1459411552884-841db9b3cc2a?w=400&q=80', 1),
(2, 'Cauliflower', 'Fresh white gobi, perfect for gobi manchurian, aloo gobi, and paratha stuffing.', 35.00, 'piece', 120, 'Cruciferous', 'https://images.unsplash.com/photo-1568702846914-96b305d2aaeb?w=400&q=80', 0),
(2, 'Green Chilli', 'Spicy green chillies to add heat to your dishes. Farm-fresh and aromatic.', 60.00, 'kg', 100, 'Fruity Vegetables', 'https://images.unsplash.com/photo-1588252303782-cb80119abd6d?w=400&q=80', 0),
(2, 'Ladies Finger (Okra)', 'Tender and fresh bhindi, ideal for bhindi masala, fry, and sambhar.', 50.00, 'kg', 90, 'Fruity Vegetables', 'https://images.unsplash.com/photo-1425543103986-22abb7d7e8d2?w=400&q=80', 0),
(2, 'Capsicum (Bell Pepper)', 'Colorful and crunchy shimla mirch. Great for stuffed capsicum, pizza toppings, and stir-fries.', 70.00, 'kg', 100, 'Fruity Vegetables', 'https://images.unsplash.com/photo-1563565375-f3fdfdbefa83?w=400&q=80', 0),
(2, 'Cabbage', 'Fresh green patta gobi for coleslaw, manchurian, and sabzi. Round, tight heads.', 25.00, 'piece', 150, 'Cruciferous', 'https://images.unsplash.com/photo-1594282486552-05b4d80fbb9f?w=400&q=80', 0),
(2, 'Beetroot', 'Deep red chukandar, naturally sweet. Excellent for juices, salads, and halwa.', 40.00, 'kg', 120, 'Root Vegetables', 'https://images.unsplash.com/photo-1593105544559-ecb03bf76f82?w=400&q=80', 1),
(2, 'Green Peas', 'Sweet and tender matar, shelled and ready to cook. Perfect for matar paneer and pulao.', 55.00, 'kg', 80, 'Legumes', 'https://images.unsplash.com/photo-1587735243615-c03f25aaff15?w=400&q=80', 0),
(2, 'Cucumber', 'Cool and refreshing kheera, great for salads, raita, and summer drinks.', 30.00, 'kg', 200, 'Fruity Vegetables', 'https://images.unsplash.com/photo-1449300079323-02e209d9d3a6?w=400&q=80', 1),
(2, 'Bitter Gourd', 'Fresh karela known for its health benefits. Perfect for karela fry and stuffed karela.', 45.00, 'kg', 70, 'Fruity Vegetables', 'https://images.unsplash.com/photo-1588165171080-c89acfa5ee83?w=400&q=80', 0);
