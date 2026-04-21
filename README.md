# Kassaopeia: Digital Wellbeing Social Platform

## 🎓 Final Year Project

**Kassaopeia** is an innovative social media platform designed from the ground up to promote and enforce digital wellbeing. Unlike traditional platforms that optimize for infinite scrolling and endless engagement, Kassaopeia features a robust, server-side time management system. Users can define custom daily usage limits, and the platform actively enforces these boundaries, locking users out with a "Timed Out" indicator to encourage healthy digital habits.

## 🚀 Features

- **Digital Wellbeing Core**: Unforgiving server-side time tracking against customizable daily limits. Prevents unhealthy binge-scrolling behavior.
- **User Authentication**: Secure signup and login system.
- **Social Networking**:
  - Create posts with text and image uploads.
  - Follow and unfollow other users.
  - Like engaging content.
- **Discovery & Profiles**: Explore the discovery page to find new users and view individual user profiles, including real-time visibility into whether a user is currently "Timed Out".
- **Usage Metrics Dashboard**: Granular insights into total usage time, daily activity, and lockout counts.
- **Minimalist Aesthetic**: Features a clean, distraction-free, fluid white UI design inspired by brutalist-elegance principles to keep the focus on content rather than gamification.

## 🛠️ Technology Stack

- **Backend**: Native PHP
- **Database**: MySQL / MariaDB (PDO)
- **Frontend**: Vanilla HTML5, CSS3, JavaScript
- **Local Dev Server**: PHP Built-in Server

## 🗂️ Project Structure

```text
kassaopeia/
├── config.php          # Database configuration and connection setup
├── schema.sql          # MySQL database schema definition
├── index.php           # Main entry point and feed
├── discover.php        # Discovery page to find new users
├── profile.php         # User profile views
├── settings.php        # User configuration (time limits)
├── metrics.php         # Dashboard for digital wellbeing stats
├── timeout.php         # The "lockout" intercept page
├── auth.php / login.php# Authentication logic
├── create_post.php     # Logic for uploading posts and images
├── toggle_follow.php   # Asynchronous follow/unfollow logic
├── toggle_like.php     # Asynchronous like logic
├── index.css           # Global stylesheet and fluid UI rules
└── uploads/            # Directory for storing user-uploaded media
```

## ⚙️ Installation & Setup Guide

Since the application uses standard PHP, no heavy frameworks or build tools/bundlers are required. Follow these steps to get a local development environment running:

### 1. Prerequisites
- **PHP** (v8.0 or newer recommended)
- **MySQL** or **MariaDB** server

### 2. Database Initialization
You need to import the SQL schema to create the `kassaopeia` database and its tables.

```bash
# Import the schema to your local MySQL server
mysql -u root -p < schema.sql
```

*(Optional)* The `config.php` file defaults to looking for a user named `kelvin` with the password `kelvin`. You can either update `config.php` to match your local MySQL credentials, or create this user in your MySQL server:

```sql
CREATE USER 'kelvin'@'localhost' IDENTIFIED BY 'kelvin';
GRANT ALL PRIVILEGES ON kassaopeia.* TO 'kelvin'@'localhost';
FLUSH PRIVILEGES;
```

### 3. Folder Permissions
Ensure that the `uploads` directory is writable by the PHP server so that user images can be stored correctly.

```bash
chmod -R 777 uploads/
```

### 4. Running the Application
Use PHP's built-in development server to run the application natively. Run the following command from the project root directory:

```bash
php -S localhost:8000
```

### 5. Open the Platform
Navigate to `http://localhost:8000` in your web browser to start using Kassaopeia.

## 🔮 Future Enhancements
- Asynchronous realtime feed updates.
- End-to-end encrypted direct messaging.
- Advanced administrative moderation panel.