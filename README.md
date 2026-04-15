# 📖 Thirukkural Learning & Quiz Platform

![Project Banner](https://img.shields.io/badge/Project-Thirukkural-blue?style=for-the-badge&logo=tux&logoColor=white)
![Language](https://img.shields.io/badge/PHP-Core-777BB4?style=for-the-badge&logo=php&logoColor=white)
![Database](https://img.shields.io/badge/MySQL-8.0-4479A1?style=for-the-badge&logo=mysql&logoColor=white)

A specialized web application designed to help users learn, understand, and test their knowledge of **Thirukkural**, the classic Tamil language text consisting of 1,330 couplets (Kurals).

---

## ✨ Key Features

### 🏛️ Learning Hub
- **Random Kural Browser**: Discover a new Kural every visit with one click.
- **Multi-Author Explanations**: View detailed interpretations from renowned scholars like **Salomon Pappaiya** and **Mu. Varadarajan (Mu. Va.)**.
- **Formatted Display**: Professional 4+3 verse layout for authentic reading experience.
- **Bilingual Interface**: Tamil labels with English translations (Sections, Divisions, and Chapters).

### 🧠 Interactive Quiz System
- **Chapter-Based Quizzes**: Test your knowledge on specific Adhigarams (Chapters).
- **Real-Time Score Tracking**: Automated grading and storage of user performance.
- **Personalized History**: Users can track their progress and previous scores in their profile.

### 👥 User & Profile Management
- **Membership Level**: Secure registration and login system for individual users.
- **Profile Dashboard**: Personalized space for users to manage their data and view achievements.

### 🛡️ Admin Suite
- **User Management**: Monitor and manage registered members.
- **Score Analytics**: View results and performance across all users.
- **Data Control**: Administrative tools for managing content through a specialized master form.

---

## 🚀 Tech Stack

- **Backend**: Core PHP (PDO-based database handling)
- **Database**: MySQL 
- **Frontend**: HTML5, CSS3, Bootstrap 5
- **Interactions**: JavaScript (AJAX for seamless quiz loading)

---

## 🛠️ Installation & Setup

1. **Clone/Download the Project**
   Place the `users` folder in your `htdocs` directory (XAMPP).

2. **Database Setup**
   - Open your MySQL management tool (e.g., PHPMyAdmin).
   - Create a database named `user_system`.
   - Import the provided SQL file: `user_system (2).sql`.

3. **Configure Database Connection**
   - Edit `include/db.config.php` if your local database credentials differ:
     ```php
     $db_host = 'localhost';
     $db_user = 'root';
     $db_pass = '';
     $db_name = 'user_system';
     ```

4. **Run Application**
   - Access the platform at: `http://localhost/users/index.php`.
   - Access Admin Panel at: `http://localhost/users/admin/index.php`.

---

## 📁 Directory Overview

- `/admin`: Administrative dashboard and management tools.
- `/include`: Core database configuration and utility scripts.
- `/views`: Reusable UI components and layouts.
- `/assets`: CSS, JS, and image resources.

---

## 🛡️ License

This project is open-sourced under the MIT License.

---

<p align="center">
  Crafted for the love of Tamil Literature 🖋️
</p>
