# Par'Axis – Online Parapharmacy

## Table of Contents

- [Overview](#overview)
- [Features](#features)
- [Tech Stack](#tech-stack)
- [Architecture](#architecture)
- [Getting Started](#getting-started)
- [Usage](#usage)
- [Contributors](#contributors)
- [Academic Context](#academic-context)
- [Contributing](#contributing)
- [License](#license)
- [Acknowledgments](#acknowledgments)

## Overview

This project was developed as part of the **Web Technologies Project (PW) – 2nd Year Engineering Program** at **Esprit School of Engineering** (Academic Year 2026–2027).

Par'Axis is an online parapharmacy web application. It brings together, in **one PHP MVC application**, a front office for customers and a back office for administrators, backed by a relational MySQL database via PDO. It integrates **six team modules** built during the *Template Integration* and *Sessions & PHP Security* workshops:

- **Customer support** (member 1): customers open support tickets and chat with the support team.
- **Catalog** (member 2): categories and products, shop window and product pages.
- **Orders and payments** (member 3): bag, checkout with simulated payment, order history, plus **Donations & associations**.
- **Health advice** (member 4): health articles with customer comments.
- **Health quiz** (member 5): quizzes with score and correct answers.
- **Events & workshops** (member 6): events with limited seats and customer registrations.

Problem solved: customers shop, get health advice, test their knowledge, join wellness events, support partner associations, and contact support in the same store, while administrators manage everything from a dedicated back office.

## Features

**Front office**
- Shop (catalog): products grid, category filters, search box, product page (price, brand, stock status).
- Home: hero "Your daily dose of well-being" with links to the shop.
- Bag: add products **without reloading the page** (fetch + JSON), change quantities (limited by the stock), item counter in the navbar.
- Checkout: delivery address (pre-filled from saved addresses) + payment method (simulated card or cash on delivery).
- My orders: order history, cancel a *pending* / *processing* order (stock comes back, payment refunded / failed).
- Health advice: list of published articles, article page, post a comment (logged-in users).
- Health quiz: list of active quizzes, answer the questions, score + correct answers.
- Events: Upcoming / Past / All filters, search, seats bar, register (logged-in customers).
- My registrations: list of the customer's registrations, cancel one (the seat is released).
- Customer support: open a ticket (optionally about a product), follow the conversation, reply while the ticket is not closed.
- Donations & associations: browse partner associations (filter by cause, search), give **money** or **care products** (reserved from stock), optional message, stay anonymous; latest donations wall; cancel pending donations.
- Class diagram links: product page shows related quizzes and support link; quizzes show their product; articles show the event where they are presented; event cards list their articles.
- Sign up / log in / log out (sign-up always forces the `customer` role), email verification, forgot/reset password, profile & delivery addresses management (`My account`), built-in or Google reCAPTCHA v2.
- Security: CSRF token on every POST form (`hash_equals`), `password_hash()` / `password_verify()`, PDO prepared statements (`ATTR_EMULATE_PREPARES = false`), brute-force lockout (5 failures / 15 min), `session_regenerate_id(true)`, `HttpOnly` + `SameSite=Lax` + `use_strict_mode` cookies, 30-minute inactivity timeout, and HTTP security headers (`X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, `Referrer-Policy`, `Content-Security-Policy`).

**Back office (admins only — HTTP 403 for non-admins)**
- Users management: list, search, filter by role/status, create user, block/unblock, change role, confirm email, delete.
- Support tickets: reply, change status (open / answered / closed), delete a ticket and its conversation.
- Categories: *Product* categories (shop) and *Association* categories (donations) with tabs, add, edit, delete.
- Products: add, change stock, delete, stock status (in stock / low stock / out of stock).
- Orders: filter by status, change order status and payment status, delete an order.
- Associations & Donations: CRUD associations, show/hide, filter donations, change status (pending → confirmed → delivered / cancelled), delete.
- Articles & Comments: add, publish / unpublish, delete articles and moderate comments.
- Quizzes & Questions: add, activate/deactivate, delete quizzes and manage questions.
- Events & Registrations: create, edit (capacity validated against seats taken), delete events and toggle/delete registrations.
- Sidebar with automatic active link highlighting; admins browsing the front office see a read-only banner and customer actions are enforced server-side (`CUSTOMER_ACTIONS`).

## Tech Stack

### Frontend
- HTML5, CSS3 (`assets/css/front.css`, `assets/css/admin.css`, `assets/css/users.css`, `assets/css/users-admin.css`)
- JavaScript (vanilla – `assets/js/main.js`)
- Google Fonts (DM Sans, Manrope)

### Backend
- PHP 8+ (MVC architecture with explicit `require_once` file links, no framework)
- MySQL / MariaDB via PDO (`Database::getConnexion()` Singleton)
- Pure OOP Entity models (`models/*.php` with private attributes, getters/setters, `fromArray()`)

## Architecture

One entry point for the front office **and** the back office: `index.php?action=<key>` (default action: `home`).

```
index.php                          front controller (session hardening, timeout, headers, explicit require_once & switch($action) routing)
config/
  config.php                       settings (database, app URL, mail, captcha, security)
  config.local.example.php         copy to config.local.php for local secrets (not committed)
  database.php                     Database Singleton (PDO with ATTR_EMULATE_PREPARES => false)
controllers/
  Controller.php                   base: render(), capture(), redirect(), isPost(), requireAuth(), requireRole(), requireAdmin(), blockAdmin(), checkCsrf()
  HomeController.php               FRONT – home page
  LoginController.php, SignupController.php, PasswordResetController.php,
  ProfileController.php, CaptchaController.php, UsersAdminController.php
  PlaceholderController.php        BACK  – Overview
  SupportController.php / AdminController.php
  ShopController.php / CategoriesController.php / ProductsController.php
  BagController.php / MyOrdersController.php / OrdersController.php
  DonationsController.php / AssociationsController.php / DonationsAdminController.php
  HealthAdviceController.php / ArticlesController.php / CommentsController.php
  HealthQuizController.php / QuizzesController.php / QuizQuestionsController.php
  EventsController.php / EventsAdminController.php / RegistrationsController.php
models/                            pure OOP Entities (private attributes, getters/setters, fromArray — no SQL)
  Model.php, User.php, AuthToken.php, PasswordReset.php, LoginAttempt.php, Address.php,
  Category.php, Product.php, Order.php, OrderLine.php, Payment.php,
  Association.php, Donation.php, DonationItem.php,
  Article.php, ArticleComment.php, Quiz.php, QuizQuestion.php,
  Event.php, EventRegistration.php, Ticket.php, TicketReply.php
views/
  layout.php                       frontoffice layout wrapper (delegates to FrontOffice/includes/top.php & bottom.php)
  layout_admin.php                 backoffice layout wrapper (delegates to BackOffice/partials/top.php & bottom.php)
  FrontOffice/
    includes/                      top.php, head.php, spinner.php, navbar.php, footer.php, scripts.php, bottom.php
    shop.php, product.php, bag.php, my-orders.php, donations.php, my-donations.php,
    events.php, my-registrations.php, health-advice.php, article.php, quiz.php,
    quiz-play.php, quiz-result.php, support.php, my-account.php, home.php
  BackOffice/
    partials/                      top.php, head.php, sidebar.php, header.php, footer.php, scripts.php, bottom.php
    admin.php, articles.php, associations.php, categories.php, comments.php,
    donations-admin.php, events-admin.php, orders.php, products.php,
    quiz-questions.php, quizzes.php, registrations.php, users-admin.php, placeholder.php
  auth/                            login.php, signup.php, verify-email.php, forgot-password.php, reset-password.php
services/
  Auth.php, Cart.php, Mailer.php, Security.php
helpers/
  helpers.php                      navActive(), isActive(), e(), currentUser(), loginUser(), logoutUser(),
                                   isAdmin(), isVerified(), money(), fmtDate(), flash(), takeFlash(), config()
database/
  paraxis.sql                      complete MySQL schema (21 tables) + seed data
```

## Getting Started

### Prerequisites

- **PHP 8.0+** and **MySQL / MariaDB** (or **XAMPP / WAMP**).

#### PHP Installation

1. Download PHP from the official website: [PHP – Downloads](https://www.php.net/downloads.php).
2. Install PHP according to your operating system:
   - For **Windows**, you can use [XAMPP](https://www.apachefriends.org/) or [WampServer](https://www.wampserver.com/).
   - For **macOS**, use [Homebrew](https://brew.sh/):
     ```bash
     brew install php
     ```
   - For **Linux** (Ubuntu/Debian):
     ```bash
     sudo apt update
     sudo apt install php php-mysql php-gd
     ```
3. Verify PHP installation in your terminal:
   ```bash
   php -v
   ```

### Installation

1. Clone the repository:
   ```bash
   git clone https://github.com/<organisation>/Esprit-PW-<Classe>-2026-Paraxis.git
   cd Esprit-PW-<Classe>-2026-Paraxis
   ```
2. Import the database:
   - Start **Apache** and **MySQL** (in XAMPP/WAMP).
   - Open phpMyAdmin (`http://localhost/phpmyadmin`), go to the **Import** tab, and import [`database/paraxis.sql`](./database/paraxis.sql).
3. Configure local settings if needed:
   - Check `config/config.php` (`db` credentials and `app.url`).
   - Copy `config/config.local.example.php` to `config/config.local.php` for SMTP email credentials (never commit `config.local.php`).
4. Run the application:
   - With PHP built-in server:
     ```bash
     php -S localhost:8000
     ```
     Then open `http://localhost:8000/index.php`.
   - Or with XAMPP/WAMP: place the folder in `htdocs` / `www` and open `http://localhost/paraxis/index.php?action=home`.

## Usage

### Demo Accounts

| Account  | Email                     | Password       | Redirects to                    |
|----------|---------------------------|----------------|---------------------------------|
| Admin    | `admin@paraxis.demo`      | `Admin123!`    | `?action=orders` (back office)  |
| Customer | `customer@paraxis.demo`   | `Customer123!` | `?action=shop`                  |
| Customer | Register via **Sign up**  | 8+ chars (letter + number) | `?action=shop` (or `?next=`) |

> Card payments are simulated (`4242 4242 4242 4242` = accepted, `4000 0000 0000 0002` = declined). Card numbers are never stored.

### Test Scenario
1. **Home** → **Explore products**. **Shop**: filter, search, click **+** or **Add to bag** (AJAX without reload). **Bag**: adjust quantities → log in → checkout.
2. **My orders**: cancel a `pending` order → stock is restored and payment updated.
3. **Health advice**: read an article, post a comment.
4. **Quiz**: take a quiz and view your score.
5. **Events**: filter, search, **Register**, and manage registrations in **My registrations**.
6. **Donations**: choose an association → **Donate** money or products → view/cancel in **My donations**.
7. **Support**: open a ticket and reply.
8. **Back office**: log in as `admin@paraxis.demo` to manage Users, Support tickets, Categories, Products, Orders, Associations, Donations, Articles, Comments, Quizzes, Questions, Events, and Registrations. Trying to open `?action=admin` or `?action=orders` as a `customer` returns HTTP `403 Access denied`.

## Contributors

| Member   | Module                         |
|----------|--------------------------------|
| Member 1 – *[name]* | Customer support (tickets) & Users admin |
| Member 2 – *[name]* | Catalog (categories, products) & Sign up |
| Member 3 – *[name]* | Orders, payments & Donations / Associations |
| Member 4 – Mariem Sammar | Health advice (articles, comments) & Password reset |
| Member 5 – *[name]* | Health quiz & Security / CAPTCHA |
| Member 6 – *[name]* | Events, workshops & Profile / Addresses |

## Academic Context

Developed at **Esprit School of Engineering – Tunisia**
Web Technologies Project (PW) – 2A | 2026–2027 | Team **Axis**

## Contributing

We welcome contributions to improve this project!

1. **Fork the repository** on GitHub.
2. **Clone your fork** locally:
   ```bash
   git clone https://github.com/<your-username>/Esprit-PW-<Classe>-2026-Paraxis.git
   cd Esprit-PW-<Classe>-2026-Paraxis
   ```
3. Create a feature branch: `git checkout -b feature/<module-name>`
4. Commit your changes: `git commit -m "Add <module-name> module"`
5. Push the branch: `git push origin feature/<module-name>`
6. Open a **Pull Request**.

## License

This project is licensed under the **MIT License**. For more details, see the [LICENSE](./LICENSE) file. It is an academic project of **Esprit School of Engineering**.

## Acknowledgments

- **Esprit School of Engineering** and the Web Technologies Project teaching team.
- Workshops *Template Integration* and *Sessions et Sécurité PHP* (Web Technologies Project 2026–2027).
