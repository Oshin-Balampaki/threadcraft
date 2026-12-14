ThreadCraft - Sustainable Fashion (fictitious business, university coursework)
EC3352 Dynamic Web Programming - Assessment 4: Final System
Oshin Balampaki (00022129) - Vendor Section

HOW TO RUN (XAMPP)
1. Copy this folder to  C:\xampp\htdocs\threadcraft
2. Start Apache and MySQL in the XAMPP control panel.
3. phpMyAdmin > Import > choose sql/threadcraft.sql (creates the "threadcraft" database with sample data).
4. Open http://localhost/threadcraft/   (PHP 8.1 or newer; DB user root, empty password;
   change with TC_DB_* environment variables or app/core/Database.php).

DEMO LOGINS (password for all: Password@123)
  Customer  customer1@threadcraft.test      http://localhost/threadcraft/login.php
  Vendor    vendor1@threadcraft.test        http://localhost/threadcraft/vendor/login.php
  Admin     admin@threadcraft.test          http://localhost/threadcraft/admin/login.php

STRUCTURE (MVC with OOP)
  *.php, vendor/*.php, admin/*.php   Front controllers: one short file per URL, calls a controller
  app/core/         Database, Session, Flash, Csrf, Auth, Http, Html, Validator, ReportRange, View, Controller
  app/models/       User, Vendor, Product, Category, Review, Order, OrderStatus, Cart, Report (all SQL lives here)
  app/controllers/  Home, Shop, Cart, Checkout, Auth, Customer, Vendor\*, Admin\*
  app/views/        HTML templates, shared layout and partials
  assets/           CSS, JavaScript, original SVG product images
  sql/              threadcraft.sql

Only HTML, CSS, JavaScript and PHP are used. No external libraries or frameworks.
No payment information is collected (cash on delivery).
