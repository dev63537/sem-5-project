# Radhika Restaurant QR Menu & Ordering System
Amreli, Gujarat — Shared Hosting Production-Ready Web Application

A lightweight, mobile-first, and installable PWA QR ordering system for single-site restaurant operations. Built using pure PHP 8+, MySQL, Vanilla JS, and Bootstrap 5.

---

## Table of Contents
1. [Project Directory Layout](#1-project-directory-layout)
2. [Database Schema Overview](#2-database-schema-overview)
3. [Key Features](#3-key-features)
4. [Deployment Guide](#4-deployment-guide)
   - [Shared Hosting (cPanel / Hostinger / InfinityFree)](#shared-hosting-cpanel--hostinger--infinityfree)
   - [Local Development (XAMPP / WampServer)](#local-development-xampp--wampserver)
5. [Installation Wizard](#5-installation-wizard)
6. [Default Staff Portals & Credentials](#6-default-staff-portals--credentials)
7. [Security Audits & Mitigations](#7-security-audits--mitigations)
8. [Maintenance & Diagnostics](#8-maintenance--diagnostics)

---

## 1. Project Directory Layout

```
d:/sem-5 project/
├── .htaccess                   # Rewrite rules for pretty /table/X URLs
├── index.php                   # Customer landing & menu view
├── login.php                   # Staff unified login page
├── logout.php                  # Destroys sessions
├── manifest.json               # PWA configuration
├── sw.js                       # Service worker for caching and offline PWA support
├── database.sql                # SQL schema script
├── install.php                 # Web installation wizard
├── assets/
│   ├── css/
│   │   └── style.css           # Premium dark theme and custom styles
│   ├── js/
│   │   ├── app.js              # Customer cart & frontend operations
│   │   └── qrcode.min.js       # Client-side QR code generator library
│   ├── images/
│   │   ├── logo.png            # Radhika Restaurant branding
│   │   ├── placeholder.jpg     # Fallback menu image
│   │   └── uploads/            # Target directory for uploaded food images
│   └── audio/
│       └── notification.mp3    # Alert sound for cashier and kitchen (synthesised via Web Audio)
├── includes/
│   ├── db.php                  # PDO connection and shared configurations (Generated)
│   ├── auth.php                # Session-based auth verification and CSRF functions
│   ├── header.php              # Global head tag and style links
│   └── footer.php              # Global scripts and footer markups
├── table/
│   └── index.php               # Handles QR table scans and redirects to menu
├── api/
│   ├── place_order.php         # Creates new orders
│   ├── get_order_status.php    # Polling endpoint for customer order tracking
│   ├── call_waiter.php         # Creates waiter assistance requests
│   ├── get_waiter_calls.php    # Polling endpoint for active cashier/kitchen waiter alerts
│   ├── resolve_waiter_call.php # Cashier/Admin resolves a call
│   ├── cashier_orders.php      # Polling endpoint for cashier dashboards
│   ├── kitchen_orders.php      # Polling endpoint for kitchen dashboards
│   └── update_order.php        # Updates order status (Accept, Prepare, Ready, etc.)
├── admin/
│   ├── index.php               # Admin dashboard (Redirects to dashboard.php)
│   ├── dashboard.php           # Admin metrics and navigation hub
│   ├── categories.php          # Category CRUD
│   ├── menu.php                # Menu item CRUD with image uploads
│   ├── tables.php              # Table management
│   ├── qrcodes.php             # Table QR generation and printing interface
│   ├── users.php               # Staff user accounts CRUD
│   ├── calls.php               # Log of waiter calls
│   └── reports.php             # Daily sales and orders analytics reports
└── cashier/
    └── dashboard.php           # Cashier panel (Manage pending, accept/reject, active orders)
└── kitchen/
    └── dashboard.php           # Kitchen panel (Accepted, preparing, and ready statuses)
```

---

## 2. Database Schema Overview

The MySQL normalized database comprises 10 tables:
- `roles`: Employee system definitions.
- `users`: Staff account credentials and roles mapping.
- `categories`: Menu item classifications.
- `menu_items`: Dish catalog items including images, price, and availability.
- `tables`: Physical tables and system statuses.
- `orders`: Table orders master records.
- `order_items`: Ordered quantities and historical item prices.
- `order_status_history`: Timestamped state change tracker for audit lines.
- `waiter_calls`: Tables pager system calls.
- `settings`: Global configurations (Restaurant name, location, ready delay buffer).

---

## 3. Key Features

- **PWA Capabilities**: Off-line fallback view, installable web application banners on Android & iOS.
- **Client-Side QR Code Generation**: No composer dependencies, generates printable QR cards directly from the Admin Panel.
- **Micro-Animations & Audio Notifications**: Sound alarms play dynamically via HTML5 Web Audio API on staff dashboards when new orders arrive.
- **Smart Append Ordering**: Customers can append dishes to their pending order until the cashier accepts it. After acceptance, additions create a new distinct order to avoid kitchen confusion.
- **Status Masking Delay**: Introduces a configurable delay (default 15s) between the kitchen marking a dish "Ready" and the customer tracking screen updating to prevent client queues before waiter delivery.

---

## 4. Deployment Guide

### Shared Hosting (cPanel / Hostinger / InfinityFree)

1. **Upload Files**:
   - Log in to your hosting control panel file manager.
   - Navigate to `public_html/` (or your target sub-folder).
   - Upload all files and folders retaining the project folder hierarchy.
2. **Configure Folder Permissions**:
   - Verify `assets/images/uploads/` has write permission (`0755` or `0777` if required by hosting providers).
   - Verify `includes/` has write permission so the installer can write `db.php` automatically.
3. **Database Configuration**:
   - Log in to cPanel -> **MySQL Database Wizard**.
   - Create a database, database user, write down database name/user/password, and map user permissions (Select, Insert, Update, Delete, Create, Drop, Alter, Index).
4. **URL Rewrite Check**:
   - The `.htaccess` file is pre-configured for Apache web servers. If you deploy in a subdirectory (e.g., `radhikarestaurant.com/menu/`), make sure to adjust `RewriteBase` inside `.htaccess` or verify mod_rewrite is enabled.

### Local Development (XAMPP / WampServer)

1. Copy the project folder into your `htdocs/` (XAMPP) or `www/` (WampServer) directory.
2. Launch Apache and MySQL servers via your control panel.
3. Open a browser and navigate to `http://localhost/[project_folder_name]/install.php`.

---

## 5. Installation Wizard

1. Open your browser and navigate to `http://yourdomain.com/install.php` (or local equivalent).
2. Enter your MySQL Server configurations:
   - **Database Host**: (usually `localhost`)
   - **Database Name**: (e.g., `radhika_db`)
   - **Database Username**: (e.g., `root`)
   - **Database Password**: (enter password)
3. Enter desired portal usernames and passwords for Admin, Cashier, and Kitchen.
4. Click **Install & Initialize Database**. The system automatically creates the database structure, sets up 15 default tables, inserts default menu categories, hashes portal credentials, and generates `includes/db.php`.
5. **IMPORTANT**: For security, delete `install.php` from your server root folder after successful completion.

---

## 6. Default Staff Portals & Credentials

The system provides a unified login screen at `/login.php`. Once authenticated, users are routed automatically to their dashboards:

| User Role | Default Username | Default Password | Access Portal |
| :--- | :--- | :--- | :--- |
| **Owner / Admin** | `admin` | `admin123` | `/admin/dashboard.php` |
| **Cashier / Desk** | `cashier` | `cashier123` | `/cashier/dashboard.php` |
| **Kitchen Team** | `kitchen` | `kitchen123` | `/kitchen/dashboard.php` |

---

## 7. Security Audits & Mitigations

- **SQL Injection Prevention**: All queries utilize PHP PDO prepared statements.
- **XSS Protections**: Text inputs are processed via `htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8')` before database write or UI rendering.
- **CSRF Mitigations**: Forms carry a cryptographically secure token checked on POST.
- **Secure Image Upload**:
  - Upload file size checks.
  - Image MIME type validation (Accepts only JPG, PNG, WEBP).
  - Sanitized target names.
  - Automatic resizing and compression to WEBP format (70% reduction in storage).
- **Table Lock Protection**: Users can only place orders when a valid table ID is stored in the PHP server session (set via scanning the table QR code). View-only mode is automatically enforced for direct URL hits without a table parameter.

---

## 8. Maintenance & Diagnostics

- **To print QR Codes**: Go to Admin Portal -> **QR Codes** -> Click **Print QR Sheet**. Set printer options to print background colors and select Portrait layout.
- **Diagnostics check**: In case of database configuration errors, you can delete `includes/db.php` to trigger the installation wizard again.
