-- =============================================================================
-- Par'Axis — Complete MySQL Database Schema & Initial Seed Data
-- Import in phpMyAdmin (Import tab or SQL tab)
-- =============================================================================

CREATE DATABASE IF NOT EXISTS paraxis
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE paraxis;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS ticket_reviews;
DROP TABLE IF EXISTS ticket_replies;
DROP TABLE IF EXISTS tickets;
DROP TABLE IF EXISTS quiz_attempts;
DROP TABLE IF EXISTS quiz_questions;
DROP TABLE IF EXISTS quizzes;
DROP TABLE IF EXISTS event_registrations;
DROP TABLE IF EXISTS article_comments;
DROP TABLE IF EXISTS articles;
DROP TABLE IF EXISTS events;
DROP TABLE IF EXISTS donation_items;
DROP TABLE IF EXISTS donations;
DROP TABLE IF EXISTS associations;
DROP TABLE IF EXISTS payments;
DROP TABLE IF EXISTS order_lines;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS products;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS addresses;
DROP TABLE IF EXISTS login_attempts;
DROP TABLE IF EXISTS password_resets;
DROP TABLE IF EXISTS auth_tokens;
DROP TABLE IF EXISTS users;

SET FOREIGN_KEY_CHECKS = 1;

-- -----------------------------------------------------------------------------
-- 1. Users & Security Module
-- -----------------------------------------------------------------------------
CREATE TABLE users (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  name          VARCHAR(100) NOT NULL,
  email         VARCHAR(150) NOT NULL UNIQUE,
  phone         VARCHAR(20)  NULL,
  password_hash VARCHAR(255) NOT NULL,
  role          ENUM('customer', 'admin') NOT NULL DEFAULT 'customer',
  is_verified   TINYINT(1)   NOT NULL DEFAULT 0,
  verify_token  VARCHAR(64)  NULL,
  is_blocked    TINYINT(1)   NOT NULL DEFAULT 0,
  created_at    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE auth_tokens (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  user_id    INT         NOT NULL,
  selector   VARCHAR(18) NOT NULL UNIQUE,
  token_hash VARCHAR(64) NOT NULL,
  expires_at DATETIME    NOT NULL,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE password_resets (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  user_id    INT         NOT NULL,
  token_hash VARCHAR(64) NOT NULL,
  expires_at DATETIME    NOT NULL,
  used       TINYINT(1)  NOT NULL DEFAULT 0,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_password_resets_token (token_hash)
) ENGINE=InnoDB;

CREATE TABLE login_attempts (
  id           INT AUTO_INCREMENT PRIMARY KEY,
  email        VARCHAR(150) NOT NULL,
  ip_address   VARCHAR(45)  NOT NULL,
  attempted_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_login_attempts_email (email),
  INDEX idx_login_attempts_ip (ip_address)
) ENGINE=InnoDB;

CREATE TABLE addresses (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  user_id     INT          NOT NULL,
  street      VARCHAR(200) NOT NULL,
  city        VARCHAR(100) NOT NULL,
  governorate VARCHAR(100) NOT NULL,
  postal_code VARCHAR(10)  NULL,
  phone       VARCHAR(20)  NULL,
  is_default  TINYINT(1)   NOT NULL DEFAULT 0,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- -----------------------------------------------------------------------------
-- 2. Catalog Module (Categories & Products)
-- -----------------------------------------------------------------------------
CREATE TABLE categories (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  type        ENUM('product', 'association') NOT NULL DEFAULT 'product',
  name        VARCHAR(100) NOT NULL,
  emoji       VARCHAR(16)  NOT NULL DEFAULT '',
  description VARCHAR(255) NOT NULL DEFAULT ''
) ENGINE=InnoDB;

CREATE TABLE products (
  id                  INT AUTO_INCREMENT PRIMARY KEY,
  category_id         INT            NOT NULL,
  name                VARCHAR(150)   NOT NULL,
  brand               VARCHAR(100)   NOT NULL DEFAULT 'Par''Axis',
  price               DECIMAL(10, 3) NOT NULL DEFAULT 0.000,
  stock               INT            NOT NULL DEFAULT 0,
  low_stock_threshold INT            NOT NULL DEFAULT 5,
  emoji               VARCHAR(16)    NOT NULL DEFAULT '🧴',
  color               VARCHAR(20)    NOT NULL DEFAULT '#e8f1e9',
  description         TEXT           NOT NULL,
  created_at          TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- -----------------------------------------------------------------------------
-- 3. Orders & Payments Module
-- -----------------------------------------------------------------------------
CREATE TABLE orders (
  id               INT AUTO_INCREMENT PRIMARY KEY,
  user_id          INT            NULL,
  customer_name    VARCHAR(100)   NOT NULL,
  customer_email   VARCHAR(150)   NOT NULL,
  shipping_address VARCHAR(255)   NOT NULL,
  total            DECIMAL(10, 3) NOT NULL DEFAULT 0.000,
  status           ENUM('pending', 'processing', 'shipped', 'delivered', 'cancelled') NOT NULL DEFAULT 'pending',
  created_at       DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  cancelled_at     DATETIME       NULL,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE order_lines (
  id           INT AUTO_INCREMENT PRIMARY KEY,
  order_id     INT            NOT NULL,
  product_id   INT            NULL,
  product_name VARCHAR(150)   NOT NULL,
  unit_price   DECIMAL(10, 3) NOT NULL,
  quantity     INT            NOT NULL,
  line_total   DECIMAL(10, 3) NOT NULL,
  FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE payments (
  id                    INT AUTO_INCREMENT PRIMARY KEY,
  order_id              INT            NOT NULL,
  amount                DECIMAL(10, 3) NOT NULL,
  method                ENUM('card', 'cash_on_delivery') NOT NULL DEFAULT 'card',
  status                ENUM('pending', 'paid', 'failed', 'refunded') NOT NULL DEFAULT 'pending',
  paid_at               DATETIME       NULL,
  refunded_at           DATETIME       NULL,
  transaction_reference VARCHAR(100)   NULL,
  FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- -----------------------------------------------------------------------------
-- 4. Donations & Associations Module
-- -----------------------------------------------------------------------------
CREATE TABLE associations (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  category_id INT            NOT NULL,
  name        VARCHAR(150)   NOT NULL UNIQUE,
  description TEXT           NOT NULL,
  email       VARCHAR(150)   NOT NULL,
  phone       VARCHAR(30)    NOT NULL DEFAULT '',
  address     VARCHAR(200)   NOT NULL DEFAULT '',
  logo        VARCHAR(255)   NOT NULL DEFAULT '',
  goal_amount DECIMAL(10, 2) NOT NULL DEFAULT 1000.00,
  active      TINYINT(1)     NOT NULL DEFAULT 1,
  created_at  DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE donations (
  id             INT AUTO_INCREMENT PRIMARY KEY,
  user_id        INT            NULL,
  association_id INT            NOT NULL,
  donor_name     VARCHAR(100)   NOT NULL,
  donor_email    VARCHAR(150)   NOT NULL,
  type           ENUM('money', 'product') NOT NULL DEFAULT 'money',
  amount         DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
  message        VARCHAR(500)   NOT NULL DEFAULT '',
  anonymous      TINYINT(1)     NOT NULL DEFAULT 0,
  status         ENUM('pending', 'confirmed', 'delivered', 'cancelled') NOT NULL DEFAULT 'pending',
  created_at     DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
  FOREIGN KEY (association_id) REFERENCES associations(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE donation_items (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  donation_id INT NOT NULL,
  product_id  INT NOT NULL,
  quantity    INT NOT NULL,
  FOREIGN KEY (donation_id) REFERENCES donations(id) ON DELETE CASCADE,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- -----------------------------------------------------------------------------
-- 5. Events & Workshops Module
-- -----------------------------------------------------------------------------
CREATE TABLE events (
  id               INT AUTO_INCREMENT PRIMARY KEY,
  title            VARCHAR(150) NOT NULL,
  description      TEXT         NOT NULL,
  location         VARCHAR(150) NOT NULL,
  event_date       DATETIME     NOT NULL,
  duration_minutes INT          NOT NULL DEFAULT 90,
  capacity         INT          NOT NULL DEFAULT 20,
  active           TINYINT(1)   NOT NULL DEFAULT 1,
  created_at       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE event_registrations (
  id                INT AUTO_INCREMENT PRIMARY KEY,
  event_id          INT          NOT NULL,
  user_id           INT          NULL,
  participant_name  VARCHAR(100) NOT NULL,
  participant_email VARCHAR(150) NOT NULL,
  phone             VARCHAR(30)  NOT NULL DEFAULT '',
  status            ENUM('registered', 'waitlist', 'cancelled') NOT NULL DEFAULT 'registered',
  reminder_sent_at  DATETIME     NULL,
  created_at        DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- -----------------------------------------------------------------------------
-- 6. Health Advice Module (Articles & Comments)
-- -----------------------------------------------------------------------------
CREATE TABLE articles (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  event_id   INT          NULL,
  title      VARCHAR(180) NOT NULL,
  author     VARCHAR(100) NOT NULL DEFAULT 'Pharmacy team',
  emoji      VARCHAR(16)  NOT NULL DEFAULT '📝',
  published  TINYINT(1)   NOT NULL DEFAULT 1,
  views      INT          NOT NULL DEFAULT 0,
  content    TEXT         NOT NULL,
  created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE article_comments (
  id             INT AUTO_INCREMENT PRIMARY KEY,
  article_id     INT          NOT NULL,
  user_id        INT          NULL,
  author         VARCHAR(100) NOT NULL,
  content        TEXT         NOT NULL,
  status         ENUM('approved', 'flagged', 'rejected') NOT NULL DEFAULT 'approved',
  flagged_reason VARCHAR(255) NULL,
  created_at     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (article_id) REFERENCES articles(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- -----------------------------------------------------------------------------
-- 7. Health Quiz Module
-- -----------------------------------------------------------------------------
CREATE TABLE quizzes (
  id                INT AUTO_INCREMENT PRIMARY KEY,
  product_id        INT          NULL,
  title             VARCHAR(150) NOT NULL,
  category          VARCHAR(100) NOT NULL DEFAULT 'General',
  emoji             VARCHAR(16)  NOT NULL DEFAULT '🧠',
  active            TINYINT(1)   NOT NULL DEFAULT 1,
  max_attempts      INT          NOT NULL DEFAULT 3,
  time_per_question INT          NOT NULL DEFAULT 30,
  description       TEXT         NOT NULL,
  created_at        DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE quiz_questions (
  id             INT AUTO_INCREMENT PRIMARY KEY,
  quiz_id        INT                  NOT NULL,
  product_id     INT                  NULL,
  article_id     INT                  NULL,
  question       VARCHAR(255)         NOT NULL,
  option_a       VARCHAR(180)         NOT NULL,
  option_b       VARCHAR(180)         NOT NULL,
  option_c       VARCHAR(180)         NOT NULL,
  correct_option ENUM('a', 'b', 'c')  NOT NULL,
  FOREIGN KEY (quiz_id) REFERENCES quizzes(id) ON DELETE CASCADE,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL,
  FOREIGN KEY (article_id) REFERENCES articles(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE quiz_attempts (
  id              INT AUTO_INCREMENT PRIMARY KEY,
  quiz_id         INT          NOT NULL,
  user_id         INT          NULL,
  player_name     VARCHAR(100) NOT NULL,
  score           INT          NOT NULL DEFAULT 0,
  total_questions INT          NOT NULL DEFAULT 0,
  percentage      DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  badge_label     VARCHAR(40)  NOT NULL DEFAULT 'Beginner',
  time_spent      INT          NOT NULL DEFAULT 0,
  created_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (quiz_id) REFERENCES quizzes(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- -----------------------------------------------------------------------------
-- 8. Customer Support Module (Tickets, Replies & Post-Closure Reviews)
-- -----------------------------------------------------------------------------
CREATE TABLE tickets (
  id             INT AUTO_INCREMENT PRIMARY KEY,
  user_id        INT          NULL,
  product_id     INT          NULL,
  customer_name  VARCHAR(100) NOT NULL,
  customer_email VARCHAR(150) NOT NULL,
  issue_type     VARCHAR(40)  NOT NULL DEFAULT 'general',
  priority       ENUM('low', 'normal', 'high', 'urgent') NOT NULL DEFAULT 'normal',
  subject        VARCHAR(180) NOT NULL,
  message        TEXT         NOT NULL,
  status         ENUM('open', 'answered', 'closed') NOT NULL DEFAULT 'open',
  answered_at    DATETIME     NULL,
  closed_at      DATETIME     NULL,
  auto_closed    TINYINT(1)   NOT NULL DEFAULT 0,
  review_token   VARCHAR(64)  NULL,
  created_at     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE ticket_replies (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  ticket_id   INT                      NOT NULL,
  message     TEXT                     NOT NULL,
  author_role ENUM('customer', 'admin') NOT NULL DEFAULT 'customer',
  created_at  DATETIME                 NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (ticket_id) REFERENCES tickets(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE ticket_reviews (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  ticket_id     INT          NOT NULL UNIQUE,
  user_id       INT          NULL,
  product_id    INT          NULL,
  reviewer_name VARCHAR(100) NOT NULL,
  target_type   ENUM('support', 'product') NOT NULL DEFAULT 'support',
  rating        TINYINT      NOT NULL,
  comment       TEXT         NOT NULL,
  created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (ticket_id) REFERENCES tickets(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- =============================================================================
-- Seed Data
-- =============================================================================

-- Demo accounts: admin@paraxis.demo / Admin123! | customer@paraxis.demo / Customer123!
INSERT INTO users (id, name, email, password_hash, role, is_verified) VALUES
(1, 'Admin Demo',    'admin@paraxis.demo',    '$2y$10$EiXvkOWm.m0GXngqkRfv0.2p5MOyLcAogp0pSdqR8MwGGhYa9LSDC', 'admin',    1),
(2, 'Demo Customer', 'customer@paraxis.demo', '$2y$10$y4BCtwqvBGDTHU9MEi4KA..faiFnfrDYHGTsX2JHHP9n0Cs/7Zyea', 'customer', 1);

INSERT INTO categories (id, type, name, emoji, description) VALUES
(1, 'product',     'Skincare',       '🧴', 'Skincare essentials'),
(2, 'product',     'Haircare',       '💆', 'Haircare essentials'),
(3, 'product',     'Hygiene',        '🧼', 'Hygiene essentials'),
(4, 'product',     'Sun care',       '☀️', 'Sun care essentials'),
(5, 'association', 'Health',         '🩺', 'Care, medicine and first aid'),
(6, 'association', 'Childhood',      '🧸', 'Children and schools'),
(7, 'association', 'Disability',     '♿', 'People with disabilities'),
(8, 'association', 'Elderly people', '👵', 'Homes and care for elderly people'),
(9, 'association', 'Other',          '🤝', 'Other causes');

INSERT INTO products (id, category_id, name, brand, price, stock, low_stock_threshold, emoji, color, description, created_at) VALUES
(1,  1, 'Daily Dew Moisturizer',   'Par''Axis', 18.900, 32, 5, '🧴', '#e8f1e9', 'A light daily cream that keeps your skin soft and hydrated.', DATE_SUB(NOW(), INTERVAL 30 DAY)),
(2,  1, 'Soft Cloud Cleanser',     'Par''Axis', 14.500, 4,  5, '🫧', '#eaf1f5', 'A gentle foaming cleanser for every skin type.', DATE_SUB(NOW(), INTERVAL 25 DAY)),
(3,  4, 'Sun Day SPF Cream',       'Par''Axis', 29.900, 12, 5, '☀️', '#f8efd8', 'SPF 50 protection for the face, non-greasy finish.', DATE_SUB(NOW(), INTERVAL 20 DAY)),
(4,  2, 'Botanical Shampoo',       'Par''Axis', 22.000, 18, 5, '🧴', '#e6eee0', 'A mild shampoo with plant extracts for daily use.', DATE_SUB(NOW(), INTERVAL 18 DAY)),
(5,  3, 'Fresh Hand Wash',         'Par''Axis', 8.900,  3,  5, '🧼', '#e4f1f0', 'Cleans gently and leaves your hands fresh.', DATE_SUB(NOW(), INTERVAL 16 DAY)),
(6,  2, 'Silky Conditioner',       'Par''Axis', 19.500, 26, 5, '💆', '#f1e8ed', 'Detangles and softens without weighing hair down.', DATE_SUB(NOW(), INTERVAL 14 DAY)),
(7,  3, 'Daily Oral Care Set',     'Par''Axis', 12.000, 11, 5, '🪥', '#e8eef7', 'Toothbrush and toothpaste for a complete routine.', DATE_SUB(NOW(), INTERVAL 12 DAY)),
(8,  4, 'After Sun Lotion',        'Par''Axis', 24.000, 0,  5, '🌿', '#edf1df', 'Soothes and cools the skin after sun exposure.', DATE_SUB(NOW(), INTERVAL 10 DAY)),
(9,  1, 'Barrier Repair Serum',    'Par''Axis', 34.500, 15, 5, '💧', '#e5f1ef', 'Ceramide and hyaluronic concentrate for sensitive skin.', DATE_SUB(NOW(), INTERVAL 6 DAY)),
(10, 2, 'Nourishing Scalp Elixir', 'Par''Axis', 27.000, 2,  5, '🌱', '#ecf2e4', 'Strengthens hair roots with rosemary and castor oil.', DATE_SUB(NOW(), INTERVAL 4 DAY)),
(11, 3, 'Sensitive Body Gel',      'Par''Axis', 15.800, 21, 5, '🛁', '#e9eef6', 'Soap-free daily shower gel for dry and reactive skin.', DATE_SUB(NOW(), INTERVAL 2 DAY)),
(12, 4, 'Mineral Sun Stick SPF50', 'Par''Axis', 26.500, 9,  5, '🌤️', '#faf0db', 'Portable pocket mineral stick for face and sensitive zones.', DATE_SUB(NOW(), INTERVAL 1 DAY));

INSERT INTO orders (id, user_id, customer_name, customer_email, shipping_address, total, status, created_at) VALUES
(1, NULL, 'Sarah K.',      'sarah@example.demo',    'Tunis', 68.400, 'pending',    DATE_SUB(NOW(), INTERVAL 12 DAY)),
(2, NULL, 'Mohamed A.',    'mohamed@example.demo',  'Tunis', 42.900, 'shipped',    DATE_SUB(NOW(), INTERVAL 8 DAY)),
(3, NULL, 'Lina N.',       'lina@example.demo',     'Tunis', 91.500, 'delivered',  DATE_SUB(NOW(), INTERVAL 4 DAY)),
(4, 2,    'Demo Customer', 'customer@paraxis.demo', 'Ariana, Tunis', 53.400, 'delivered', DATE_SUB(NOW(), INTERVAL 1 DAY));

INSERT INTO order_lines (id, order_id, product_id, product_name, unit_price, quantity, line_total) VALUES
(1, 1, 1, 'Daily Dew Moisturizer', 18.900, 2, 37.800),
(2, 1, 3, 'Sun Day SPF Cream',     29.900, 1, 29.900),
(3, 2, 4, 'Botanical Shampoo',     22.000, 1, 22.000),
(4, 2, 6, 'Silky Conditioner',     19.500, 1, 19.500),
(5, 3, 3, 'Sun Day SPF Cream',     29.900, 2, 59.800),
(6, 3, 1, 'Daily Dew Moisturizer', 18.900, 1, 18.900),
(7, 3, 7, 'Daily Oral Care Set',   12.000, 1, 12.000),
(8, 4, 9, 'Barrier Repair Serum',  34.500, 1, 34.500),
(9, 4, 1, 'Daily Dew Moisturizer', 18.900, 1, 18.900);

INSERT INTO payments (id, order_id, amount, method, status, paid_at, transaction_reference) VALUES
(1, 1, 68.400, 'card', 'paid', DATE_SUB(NOW(), INTERVAL 12 DAY), 'DEMO-1001'),
(2, 2, 42.900, 'card', 'paid', DATE_SUB(NOW(), INTERVAL 8 DAY),  'DEMO-1002'),
(3, 3, 91.500, 'card', 'paid', DATE_SUB(NOW(), INTERVAL 4 DAY),  'DEMO-1003'),
(4, 4, 53.400, 'card', 'paid', DATE_SUB(NOW(), INTERVAL 1 DAY),  'DEMO-1004');

INSERT INTO associations (id, category_id, name, description, email, phone, address, logo, goal_amount, active, created_at) VALUES
(1, 6, 'Sourire d''Enfant', 'Hygiene kits and care products for children in rural schools.', 'contact@sourire-enfant.demo', '71 100 200', 'Siliana', '', 1000.00, 1, '2026-10-01 09:00:00'),
(2, 8, 'Dar El Hana',        'A home for elderly people: daily care, medicine and comfort.',    'info@darelhana.demo',        '73 220 330', 'Sousse',  '', 1500.00, 1, '2026-10-03 10:00:00'),
(3, 7, 'Main dans la Main',  'Helps people with disabilities get the care products they need.', 'hello@maindanslamain.demo',  '74 440 550', 'Sfax',    '', 800.00,  1, '2026-10-05 11:00:00'),
(4, 5, 'Santé Pour Tous',    'Free health days and first-aid kits in poor neighbourhoods.',    'contact@santepourtous.demo', '71 660 770', 'Tunis',   '', 1200.00, 1, '2026-10-08 12:00:00');

INSERT INTO donations (id, user_id, association_id, donor_name, donor_email, type, amount, message, anonymous, status, created_at) VALUES
(1, NULL, 1, 'Sarah K.',      'sarah@example.demo',    'money',   350.00, 'Good luck with the school project!', 0, 'confirmed', DATE_SUB(NOW(), INTERVAL 10 DAY)),
(2, NULL, 2, 'Mohamed A.',    'mohamed@example.demo',  'product', 64.50,  '',                                   1, 'delivered', DATE_SUB(NOW(), INTERVAL 8 DAY)),
(3, NULL, 4, 'Lina N.',       'lina@example.demo',     'money',   120.00, 'For the first-aid kits.',            0, 'confirmed', DATE_SUB(NOW(), INTERVAL 6 DAY)),
(4, 2,    1, 'Demo Customer', 'customer@paraxis.demo', 'money',   75.00,  'Happy to help children.',            0, 'confirmed', DATE_SUB(NOW(), INTERVAL 3 DAY)),
(5, NULL, 3, 'Yassine B.',    'yassine@example.demo',  'money',   400.00, 'Keep going!',                        1, 'delivered', DATE_SUB(NOW(), INTERVAL 2 DAY)),
(6, 2,    4, 'Demo Customer', 'customer@paraxis.demo', 'money',   40.00,  'Pending transfer test.',             0, 'pending',   DATE_SUB(NOW(), INTERVAL 1 DAY));

INSERT INTO donation_items (id, donation_id, product_id, quantity) VALUES
(1, 2, 1, 2),
(2, 2, 5, 3);

INSERT INTO events (id, title, description, location, event_date, duration_minutes, capacity, active, created_at) VALUES
(1, 'Free skin consultation day',  'Meet our pharmacist for a free skin check.',      'Par''Axis store, Tunis',  DATE_FORMAT(DATE_ADD(NOW(), INTERVAL 1 DAY),  '%Y-%m-%d 10:00:00'), 90, 20, 1, '2026-11-01 09:00:00'),
(2, 'Healthy hair workshop',       'Learn a simple, gentle hair routine.',             'Par''Axis store, Tunis',  DATE_FORMAT(DATE_ADD(NOW(), INTERVAL 14 DAY), '%Y-%m-%d 15:00:00'), 90, 12, 1, '2026-11-01 09:05:00'),
(3, 'Back-to-school hygiene talk', 'Simple hygiene habits for children and parents.',  'Par''Axis store, Tunis',  '2026-10-02 16:00:00', 90, 15, 1, '2026-09-15 09:00:00'),
(4, 'Sun protection masterclass',  'Choose and apply your sun care the right way.',    'Par''Axis store, Sousse', DATE_FORMAT(DATE_ADD(NOW(), INTERVAL 7 DAY),  '%Y-%m-%d 11:00:00'), 90, 2,  1, '2026-11-02 10:00:00'),
(5, 'Hydration & barrier lab',     'Understand ceramides and sensitive skin repair.',  'Par''Axis store, Tunis',  DATE_FORMAT(DATE_ADD(NOW(), INTERVAL 14 DAY), '%Y-%m-%d 15:30:00'), 90, 10, 1, '2026-11-03 10:00:00');

INSERT INTO event_registrations (id, event_id, user_id, participant_name, participant_email, phone, status, reminder_sent_at, created_at) VALUES
(1, 1, NULL, 'Sarah K.',   'sarah@example.demo',   '22 111 222', 'registered', NULL, '2026-11-03 10:12:00'),
(2, 1, NULL, 'Mohamed A.', 'mohamed@example.demo', '55 333 444', 'registered', NULL, '2026-11-04 15:40:00'),
(3, 1, NULL, 'Lina N.',    'lina@example.demo',    '98 555 666', 'cancelled',  NULL, '2026-11-05 09:05:00'),
(4, 4, NULL, 'Sarah K.',   'sarah@example.demo',   '22 111 222', 'registered', NULL, '2026-11-06 11:30:00'),
(5, 4, NULL, 'Mohamed A.', 'mohamed@example.demo', '55 333 444', 'registered', NULL, '2026-11-07 17:20:00'),
(6, 4, NULL, 'Lina N.',    'lina@example.demo',    '98 555 666', 'waitlist',   NULL, '2026-11-08 09:10:00'),
(7, 3, NULL, 'Sarah K.',   'sarah@example.demo',   '22 111 222', 'registered', NULL, '2026-09-20 14:00:00');

INSERT INTO articles (id, event_id, title, author, emoji, published, views, content, created_at) VALUES
(1, 1,    '5 tips for hydrated skin',          'Pharmacy team', '💧', 1, 184, 'Drink enough water throughout the day, use a gentle soap-free cleanser that respects your skin barrier, moisturize morning and night while skin is slightly damp, protect your skin from UV radiation every morning, and avoid very hot showers which strip natural lipids. Consistency matters more than using dozens of steps.', '2026-11-02 10:00:00'),
(2, 4,    'Choosing the right sun protection', 'Pharmacy team', '☀️', 1, 142, 'Pick a broad-spectrum sunscreen with an SPF of 30 or 50 depending on your skin phototype and outdoor exposure. Apply a generous amount 20 minutes before going out so filters settle evenly, and reapply every two hours and immediately after swimming, sweating, or towel drying.', '2026-11-06 14:30:00'),
(3, NULL, 'Winter lip care',                   'Pharmacy team', '💋', 0, 12,  'Draft article: use a nourishing balm, avoid licking your lips and drink enough water.', '2026-11-10 09:15:00'),
(4, 2,    'Gentle hair care routine',          'Dr. Amel S.',   '💆', 1, 96,  'Healthy hair begins at the scalp. Wash with lukewarm water using a mild botanical shampoo, massage gently with your fingertips rather than nails, apply conditioner mainly on mid-lengths and ends, and protect hair from excessive heat styling.', '2026-11-12 11:00:00');

INSERT INTO article_comments (id, article_id, user_id, author, content, status, created_at) VALUES
(1, 1, NULL, 'Sarah K.',   'Very useful, thank you!',                          'approved', '2026-11-03 18:20:00'),
(2, 1, NULL, 'Mohamed A.', 'Which moisturizer do you recommend for oily skin?', 'approved', '2026-11-04 08:45:00'),
(3, 2, NULL, 'Lina N.',    'I did not know about the 20 minutes, thanks.',      'approved', '2026-11-07 12:10:00');

INSERT INTO quizzes (id, product_id, title, category, emoji, active, max_attempts, time_per_question, description, created_at) VALUES
(1, 3,    'Sun care basics', 'Sun care',  '☀️', 1, 3, 25, 'Test what you know about protecting your skin.', '2026-11-02 10:00:00'),
(2, 1,    'Hydrated skin',   'Skin care', '💧', 1, 3, 30, 'Three questions about keeping your skin hydrated every day.', '2026-11-06 14:30:00'),
(3, NULL, 'Winter lip care', 'Lip care',  '💋', 0, 3, 30, 'Draft quiz: questions are still being written.', '2026-11-10 09:15:00');

INSERT INTO quiz_questions (id, quiz_id, product_id, article_id, question, option_a, option_b, option_c, correct_option) VALUES
(1, 1, 3,  2, 'Which SPF is recommended for daily use?',           'SPF 5',         'SPF 30 or more',    'SPF 2',          'b'),
(2, 1, 12, 2, 'How often should you reapply sunscreen outdoors?',  'Every 2 hours', 'Once a day',        'Never',          'a'),
(3, 1, 3,  2, 'When should you apply sunscreen before going out?', 'Right after',   '20 minutes before', 'The day before', 'b'),
(4, 2, 1,  1, 'When should you moisturize your face?',             'Once a week',   'Morning and night', 'Never',          'b'),
(5, 2, 9,  1, 'Which shower is better for your skin?',             'Very hot',      'Ice cold',          'Lukewarm',       'c'),
(6, 2, 2,  1, 'What kind of cleanser should you use?',             'A gentle one',  'Dish soap',         'Alcohol only',   'a');

INSERT INTO quiz_attempts (id, quiz_id, user_id, player_name, score, total_questions, percentage, badge_label, time_spent, created_at) VALUES
(1, 1, NULL, 'Sarah K.',      3, 3, 100.00, 'Expert',       18, DATE_SUB(NOW(), INTERVAL 5 DAY)),
(2, 1, NULL, 'Lina N.',       2, 3, 66.67,  'Intermediate', 24, DATE_SUB(NOW(), INTERVAL 4 DAY)),
(3, 1, 2,    'Demo Customer', 2, 3, 66.67,  'Intermediate', 29, DATE_SUB(NOW(), INTERVAL 2 DAY)),
(4, 2, NULL, 'Mohamed A.',    3, 3, 100.00, 'Expert',       21, DATE_SUB(NOW(), INTERVAL 1 DAY));

INSERT INTO tickets (id, user_id, product_id, customer_name, customer_email, issue_type, priority, subject, message, status, answered_at, closed_at, auto_closed, review_token, created_at) VALUES
(1, 2,    2,    'Demo Customer', 'customer@paraxis.demo', 'urgent_incident', 'urgent', 'Urgent redness after using cleanser',   'Hello, this is urgent: I noticed redness shortly after applying the cleanser. Should I stop immediately?', 'open',     NULL,                             NULL,                             0, NULL, DATE_SUB(NOW(), INTERVAL 1 DAY)),
(2, 2,    8,    'Demo Customer', 'customer@paraxis.demo', 'refund_payment',  'high',   'Request refund for damaged lotion',     'The bottle arrived leaking, I would like a refund or replacement please.',                                 'answered', DATE_SUB(NOW(), INTERVAL 2 DAY),  NULL,                             0, NULL, DATE_SUB(NOW(), INTERVAL 3 DAY)),
(3, NULL, 3,    'Sarah K.',      'sarah@example.demo',    'product_advice',  'normal', 'Question about Sun Day SPF under makeup','Can I wear makeup over the Sun Day SPF Cream without pilling?',                                           'answered', DATE_SUB(NOW(), INTERVAL 8 DAY),  NULL,                             0, NULL, DATE_SUB(NOW(), INTERVAL 9 DAY)),
(4, 2,    1,    'Demo Customer', 'customer@paraxis.demo', 'order_delivery',  'high',   'Order delivery timing question',        'When will my Daily Dew Moisturizer parcel arrive in Ariana?',                                             'closed',   DATE_SUB(NOW(), INTERVAL 6 DAY),  DATE_SUB(NOW(), INTERVAL 4 DAY),  0, NULL, DATE_SUB(NOW(), INTERVAL 7 DAY));

INSERT INTO ticket_replies (id, ticket_id, message, author_role, created_at) VALUES
(1, 2, 'We are sorry about the damaged bottle! Please send a photo or confirm your order # so we process the refund right away.', 'admin', DATE_SUB(NOW(), INTERVAL 2 DAY)),
(2, 3, 'Yes! Wait 5 minutes after applying the SPF cream before putting on foundation.', 'admin', DATE_SUB(NOW(), INTERVAL 8 DAY)),
(3, 4, 'Your parcel has been delivered today! Feel free to reach out anytime.', 'admin', DATE_SUB(NOW(), INTERVAL 4 DAY));

INSERT INTO ticket_reviews (id, ticket_id, user_id, product_id, reviewer_name, target_type, rating, comment, created_at) VALUES
(1, 4, 2, 1, 'Demo Customer', 'support', 5, 'Very fast and polite support response, my order arrived right on time!', DATE_SUB(NOW(), INTERVAL 3 DAY));
