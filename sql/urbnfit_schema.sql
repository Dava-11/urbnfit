-- urbnfit_schema.sql
CREATE DATABASE IF NOT EXISTS urbnfit_db CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE urbnfit_db;

-- users table
CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  phone VARCHAR(20),
  address TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- products
CREATE TABLE products (
  id INT AUTO_INCREMENT PRIMARY KEY,
  sku VARCHAR(50),
  title VARCHAR(255) NOT NULL,
  description TEXT,
  price DECIMAL(10,2) NOT NULL,
  image VARCHAR(255),
  rating DECIMAL(2,1) DEFAULT 0,
  sold INT DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- sizes (association example)
CREATE TABLE product_sizes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  product_id INT NOT NULL,
  size_label VARCHAR(10) NOT NULL,
  stock INT DEFAULT 0,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- carts table (for demonstration)
CREATE TABLE carts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  session_id VARCHAR(255) NOT NULL,
  user_id INT NULL,
  product_id INT NOT NULL,
  qty INT NOT NULL DEFAULT 1,
  size VARCHAR(10),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- orders table
CREATE TABLE orders (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NULL,
  order_number VARCHAR(50) NOT NULL UNIQUE,
  total_amount DECIMAL(10,2) NOT NULL,
  status ENUM('pending','processing','shipped','delivered','cancelled') DEFAULT 'pending',
  shipping_address TEXT,
  shipping_name VARCHAR(100),
  shipping_phone VARCHAR(20),
  payment_method VARCHAR(50),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- order_items table
CREATE TABLE order_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  order_id INT NOT NULL,
  product_id INT NOT NULL,
  product_title VARCHAR(255) NOT NULL,
  product_price DECIMAL(10,2) NOT NULL,
  qty INT NOT NULL DEFAULT 1,
  size VARCHAR(10),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- seed products
INSERT INTO products (sku, title, description, price, image, rating, sold) VALUES
('UF-ZONE-HOODIE','URBNFIT Zone Hoodie Black','Hoodie sporty...','250000.00','product-1.jpg',5.0,25),
('UF-FEM-HOODIE','URBNFIT Fem Hoodie Black','Hoodie wanita...','230000.00','product-2.jpg',4.5,40),
('UF-BOXY-HOODIE','URBNFIT BOXY Hoodie Black','Boxy fit hoodie...','280000.00','product-3.jpg',4.3,29),
('UF-BASIC-TEE-W','URBNFIT Basic White Crewneck T-Shirt','Basic white tee...','100000.00','product-4.jpg',4.1,5);

-- seed sizes
INSERT INTO product_sizes (product_id, size_label, stock) VALUES
(1,'S',10),(1,'M',12),(1,'L',8),(1,'XL',5),
(2,'S',8),(2,'M',10),(2,'L',6),(2,'XL',3),
(3,'S',5),(3,'M',5),(3,'L',4),(3,'XL',2),
(4,'S',20),(4,'M',20),(4,'L',18),(4,'XL',10);
