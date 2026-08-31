# REST API with JWT Authentication (Core PHP MVC)

A secure, lightweight REST API built using **Core PHP**, following the **MVC (Model-View-Controller)** pattern, **JWT (JSON Web Token)** authentication, **User-Specific Patient Ownership**, and **Middleware-based** route protection.

---

## 📁 Directory Structure

```
project/
├── app/
│   ├── controllers/
│   │   ├── AuthController.php
│   │   └── PatientController.php
│   ├── models/
│   │   ├── User.php
│   │   └── Patient.php
│   ├── middleware/
│   │   ├── AuthMiddleware.php
│   │   └── JsonMiddleware.php
│   ├── helpers/
│   │   ├── JWT.php
│   │   └── Response.php
│   └── core/
│       ├── Database.php
│       └── Router.php
├── config/
│   └── config.php
├── public/
│   └── index.php
├── .env
├── .htaccess
└── README.md
```

---

## 🗄️ Database Setup (MySQL)

Create a MySQL database (e.g., `rest_api_jwt`) and execute the following SQL commands in **phpMyAdmin** or MySQL CLI:

```sql
CREATE DATABASE IF NOT EXISTS `rest_api_jwt` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `rest_api_jwt`;

-- 1. Users Table
CREATE TABLE IF NOT EXISTS `users` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(255) NOT NULL,
    `email` VARCHAR(255) NOT NULL UNIQUE,
    `password` VARCHAR(255) NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. Patients Table (Linked to User via user_id)
CREATE TABLE IF NOT EXISTS `patients` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `name` VARCHAR(255) NOT NULL,
    `age` INT NOT NULL,
    `gender` VARCHAR(50) NOT NULL,
    `phone` VARCHAR(50) DEFAULT NULL,
    `address` TEXT DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_patients_users` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

---

## 🔒 User-Specific Patient Ownership Rules
- **Each patient is tied to the logged-in `user_id` extracted from the JWT token.**
- `GET /api/patients` returns **only** patients created by the authenticated user.
- `PUT /api/patients/{id}` and `DELETE /api/patients/{id}` allow modifications **only** if the patient record belongs to the requesting user.
- If a user tries to view, update, or delete another user's patient record, the system returns `404 Not Found / Unauthorized`.

---

## ⚙️ Environment Configuration

Edit the `.env` file in the project root:

```env
DB_HOST=localhost
DB_NAME=rest_api_jwt
DB_USER=root
DB_PASS=

JWT_SECRET=your_super_secret_key_123456789
JWT_EXPIRY=3600
```

---

## 🚀 Server Run Options

### Option 1: WAMP Server (Apache)
Place project inside `c:/wamp64/www/REST API JWT`.
Access API at: `http://localhost/REST%20API%20JWT/api/...`

### Option 2: PHP Built-in Server
Open terminal in project root and run:
```bash
php -S localhost:8000 -t public
```
Access API at: `http://localhost:8000/api/...`

---

## 🧪 Postman API Testing Guide

### 1. User Registration (Sign Up)
- **Method:** `POST`
- **URL:** `http://localhost:8000/api/register`
- **Headers:** `Content-Type`: `application/json`
- **Body (raw JSON):**
  ```json
  {
      "name": "Jane Doe",
      "email": "jane@example.com",
      "password": "mysecretpassword"
  }
  ```

### 2. User Login (Sign In)
- **Method:** `POST`
- **URL:** `http://localhost:8000/api/login`
- **Headers:** `Content-Type`: `application/json`
- **Body (raw JSON):**
  ```json
  {
      "email": "jane@example.com",
      "password": "mysecretpassword"
  }
  ```
- **Response (200 OK):** Copy the `token` string.

### 3. Create Patient (Protected Route - User Owned)
- **Method:** `POST`
- **URL:** `http://localhost:8000/api/patients`
- **Headers:** `Content-Type`: `application/json`
- **Authorization:** `Bearer <YOUR_JWT_TOKEN>`
- **Body (raw JSON):**
  ```json
  {
      "name": "John Smith",
      "age": 35,
      "gender": "Male",
      "phone": "555-0199",
      "address": "123 Healthcare Blvd"
  }
  ```

### 4. Get User's Own Patients (Protected Route)
- **Method:** `GET`
- **URL:** `http://localhost:8000/api/patients`
- **Authorization:** `Bearer <YOUR_JWT_TOKEN>`
- **Response (200 OK):** Returns only patients belonging to the logged-in user.
