-- ═══════════════════════════════════════════════════════════
-- FreshCart — Complete Database Setup
-- Run this in phpMyAdmin SQL tab
-- ═══════════════════════════════════════════════════════════

CREATE DATABASE IF NOT EXISTS ecommerce_store
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ecommerce_store;

-- ── Categories ────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS categories (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  name       VARCHAR(100)  NOT NULL,
  slug       VARCHAR(100)  UNIQUE NOT NULL,
  icon       VARCHAR(10)   DEFAULT '🛒',
  bg_color   VARCHAR(200)  DEFAULT 'linear-gradient(135deg,#1a7a3c,#1DB954)',
  created_at TIMESTAMP     DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── Products ──────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS products (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  category_id INT           NOT NULL,
  name        VARCHAR(200)  NOT NULL,
  description TEXT,
  price       DECIMAL(10,2) NOT NULL,
  image       VARCHAR(200)  DEFAULT '',
  stock       INT           DEFAULT 0,
  featured    TINYINT(1)    DEFAULT 0,
  created_at  TIMESTAMP     DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── Users ─────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS users (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  name       VARCHAR(100)  NOT NULL,
  email      VARCHAR(100)  UNIQUE NOT NULL,
  password   VARCHAR(255)  NOT NULL,
  phone      VARCHAR(20)   DEFAULT NULL,
  is_active  TINYINT(1)    DEFAULT 1,
  created_at TIMESTAMP     DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── Orders ────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS orders (
  id             INT AUTO_INCREMENT PRIMARY KEY,
  user_id        INT           DEFAULT NULL,
  customer_name  VARCHAR(100)  NOT NULL,
  email          VARCHAR(100)  NOT NULL,
  phone          VARCHAR(20)   NOT NULL,
  address        TEXT          NOT NULL,
  city           VARCHAR(100)  NOT NULL,
  pincode        VARCHAR(10)   NOT NULL,
  payment_method VARCHAR(20)   NOT NULL,
  coupon_code    VARCHAR(50)   DEFAULT NULL,
  subtotal       DECIMAL(10,2) NOT NULL,
  discount       DECIMAL(10,2) DEFAULT 0.00,
  tax            DECIMAL(10,2) NOT NULL,
  total          DECIMAL(10,2) NOT NULL,
  status         VARCHAR(20)   DEFAULT 'pending',
  created_at     TIMESTAMP     DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── Order Items ───────────────────────────────────────────
CREATE TABLE IF NOT EXISTS order_items (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  order_id   INT           NOT NULL,
  product_id INT           NOT NULL,
  quantity   INT           NOT NULL,
  price      DECIMAL(10,2) NOT NULL,
  FOREIGN KEY (order_id)   REFERENCES orders(id)   ON DELETE CASCADE,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── Reviews ───────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS reviews (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  user_id    INT           NOT NULL,
  product_id INT           NOT NULL,
  rating     TINYINT       NOT NULL DEFAULT 5,
  comment    TEXT,
  created_at TIMESTAMP     DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id)    REFERENCES users(id)    ON DELETE CASCADE,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── Wishlist ──────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS wishlist (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  user_id    INT           NOT NULL,
  product_id INT           NOT NULL,
  created_at TIMESTAMP     DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY unique_wish (user_id, product_id),
  FOREIGN KEY (user_id)    REFERENCES users(id)    ON DELETE CASCADE,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── Coupons ───────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS coupons (
  id             INT AUTO_INCREMENT PRIMARY KEY,
  code           VARCHAR(50)   UNIQUE NOT NULL,
  discount_type  ENUM('percent','fixed') DEFAULT 'percent',
  discount_value DECIMAL(10,2) NOT NULL,
  min_order      DECIMAL(10,2) DEFAULT 0.00,
  max_uses       INT           DEFAULT 0,
  used_count     INT           DEFAULT 0,
  expires_at     DATETIME      DEFAULT NULL,
  is_active      TINYINT(1)    DEFAULT 1,
  created_at     TIMESTAMP     DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── Banners ───────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS banners (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  title         VARCHAR(100)  NOT NULL,
  subtitle      VARCHAR(100)  DEFAULT '',
  eyebrow       VARCHAR(100)  DEFAULT '',
  sub           VARCHAR(200)  DEFAULT '',
  cta_text      VARCHAR(100)  DEFAULT 'Shop Now',
  category_slug VARCHAR(100)  DEFAULT '',
  bg_color      VARCHAR(200)  DEFAULT 'linear-gradient(135deg,#1a7a3c,#1DB954)',
  image         VARCHAR(200)  DEFAULT '',
  sort_order    INT           DEFAULT 0,
  is_active     TINYINT(1)    DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── Notifications ─────────────────────────────────────────
CREATE TABLE IF NOT EXISTS notifications (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  user_id    INT           NOT NULL,
  message    TEXT          NOT NULL,
  is_read    TINYINT(1)    DEFAULT 0,
  created_at TIMESTAMP     DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ═══════════════════════════════════════════════════════════
-- SAMPLE DATA
-- ═══════════════════════════════════════════════════════════

-- ── 10 Categories ─────────────────────────────────────────
INSERT INTO categories (name, slug, icon, bg_color) VALUES
('Vegetables',        'vegetables',        '🥦', 'linear-gradient(135deg,#1a7a3c,#1DB954)'),
('Fruits',            'fruits',            '🍎', 'linear-gradient(135deg,#c2410c,#FF6B35)'),
('Beverages',         'beverages',         '☕', 'linear-gradient(135deg,#0369a1,#00B4D8)'),
('Snacks',            'snacks',            '🍿', 'linear-gradient(135deg,#92400e,#d97706)'),
('Flours',            'flours',            '🌾', 'linear-gradient(135deg,#a16207,#F5C518)'),
('Grains',            'grains',            '🍚', 'linear-gradient(135deg,#78350f,#b45309)'),
('Bakery Accessories','bakery-accessories','🧁', 'linear-gradient(135deg,#9d174d,#db2777)'),
('Cleaning Supplies', 'cleaning-supplies', '🧹', 'linear-gradient(135deg,#1d4ed8,#3b82f6)'),
('Personal Care',     'personal-care',     '🧴', 'linear-gradient(135deg,#5b21b6,#7C3AED)'),
('Kitchen Appliances','kitchen-appliances','🍳', 'linear-gradient(135deg,#c2410c,#ea580c)');

-- ── Sample Products ───────────────────────────────────────
INSERT INTO products (category_id, name, description, price, image, stock, featured) VALUES
(1,'Fresh Tomatoes','Farm-fresh tomatoes rich in vitamins. Perfect for salads and curries.',40.00,'tomato.jpg',50,1),
(1,'Potatoes 1kg','Fresh potatoes sourced directly from farms. Great for all recipes.',35.00,'potato.jpg',80,0),
(1,'Onions 500g','Fresh red onions, essential for everyday cooking.',28.00,'onion.jpg',100,0),
(1,'Carrots 500g','Crunchy fresh carrots, rich in beta-carotene.',45.00,'carrot.jpg',60,0),
(2,'Bananas (Dozen)','Fresh ripe bananas, great for breakfast and smoothies.',55.00,'banana.jpg',30,1),
(2,'Red Apples 500g','Crisp and sweet red apples imported fresh.',120.00,'apple.jpg',25,1),
(2,'Oranges 4pcs','Juicy seedless oranges packed with Vitamin C.',60.00,'orange.jpg',40,0),
(3,'Filter Coffee 200g','Premium South Indian filter coffee powder, aromatic and rich.',180.00,'filter-coffee.jpg',20,1),
(3,'Full Cream Milk 1L','Fresh pasteurized full cream milk delivered daily.',68.00,'milk.jpg',50,0),
(3,'Green Tea 25 bags','Organic green tea bags, refreshing and healthy.',120.00,'green-tea.jpg',35,0),
(4,'Potato Chips 100g','Crispy salted potato chips, perfect evening snack.',30.00,'chips.jpg',120,1),
(4,'Marie Biscuits','Classic Marie biscuits, light and crispy.',25.00,'biscuit.jpg',90,0),
(4,'Mixture 200g','Spicy South Indian mixture snack.',45.00,'mixture.jpg',60,0),
(5,'Wheat Flour 1kg','Fine ground whole wheat flour for soft rotis and breads.',55.00,'wheat-flour.jpg',40,1),
(5,'Rice Flour 500g','Fine rice flour ideal for idiyappam, kozhukattai and dosas.',38.00,'rice-flour.jpg',35,0),
(6,'Basmati Rice 1kg','Long grain premium basmati rice with natural aroma.',130.00,'basmati-rice.jpg',45,1),
(6,'Toor Dal 500g','Premium split pigeon peas, essential for sambar and dal.',72.00,'toor-dal.jpg',50,0),
(7,'Cake Mould Set','Non-stick cake moulds in 3 sizes, great for baking.',299.00,'cake-mould.jpg',15,0),
(7,'Piping Bags 10pcs','Disposable piping bags for cake decoration.',89.00,'piping-bag.jpg',25,0),
(8,'Dishwash Liquid','Powerful grease-cutting dishwash liquid, lemon fresh.',65.00,'dishwash.jpg',70,0),
(8,'Floor Cleaner 1L','Disinfectant floor cleaner with floral fragrance.',89.00,'floor-cleaner.jpg',55,1),
(9,'Bath Soap 3pcs','Moisturising bath soap with aloe vera, pack of 3.',90.00,'bath-soap.jpg',80,0),
(9,'Shampoo 200ml','Nourishing shampoo for smooth and shiny hair.',145.00,'shampoo.jpg',45,1),
(10,'Mixer Grinder','500W mixer grinder with 3 jars, ideal for Indian cooking.',2499.00,'mixer-grinder.jpg',8,1),
(10,'Electric Kettle','1.5L stainless steel electric kettle, boils water in 3 mins.',799.00,'electric-kettle.jpg',12,0);

-- ── Sample Banners ────────────────────────────────────────
INSERT INTO banners (title,subtitle,eyebrow,sub,cta_text,category_slug,bg_color,sort_order,is_active) VALUES
('Fresh','Vegetables','Farm Fresh Daily','Straight from farms · Delivered by 8am','Shop Vegetables','vegetables','linear-gradient(135deg,#1a7a3c,#1DB954)',1,1),
('Juicy','Fruits','Seasonal Picks','Hand-picked ripeness · Best prices','Shop Fruits','fruits','linear-gradient(135deg,#c2410c,#FF6B35)',2,1),
('Cool','Beverages','Stay Refreshed','Juices, teas, coffees and more','Shop Beverages','beverages','linear-gradient(135deg,#0369a1,#00B4D8)',3,1),
('Tasty','Snacks','Munch Time','Chips, biscuits and favourites','Shop Snacks','snacks','linear-gradient(135deg,#92400e,#d97706)',4,1),
('Personal','Care','Look Good Feel Good','Soaps, shampoos and essentials','Shop Care','personal-care','linear-gradient(135deg,#5b21b6,#7C3AED)',5,1);

-- ── Sample Coupons ────────────────────────────────────────
INSERT INTO coupons (code,discount_type,discount_value,min_order,max_uses,is_active) VALUES
('FRESH10','percent',10,199,100,1),
('SAVE50','fixed',50,499,50,1);
