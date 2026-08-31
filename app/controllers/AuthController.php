<?php

namespace App\Controllers;

use App\Models\User;
use App\Helpers\JWT;
use App\Helpers\Response;

class AuthController {
    private $userModel;

    public function __construct() {
        $this->userModel = new User();
    }

    public function register($request) {
        $body = $request['body'] ?? [];

        $name = trim($body['name'] ?? '');
        $email = trim($body['email'] ?? '');
        $password = trim($body['password'] ?? '');

        // Validate required fields
        if (empty($name) || empty($email) || empty($password)) {
            Response::error("Name, email, and password are required fields", 400);
        }

        // Validate email format
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Response::error("Invalid email address format", 400);
        }

        // Check duplicate email
        $existingUser = $this->userModel->findByEmail($email);
        if ($existingUser) {
            Response::error("Email is already registered", 409);
        }

        // Hash password using password_hash($password, PASSWORD_DEFAULT)
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

        // Store user in database
        $userId = $this->userModel->create([
            'name' => $name,
            'email' => $email,
            'password' => $hashedPassword
        ]);

        if ($userId) {
            Response::success("User registered successfully", [
                "user_id" => (int)$userId,
                "name" => $name,
                "email" => $email
            ], 201);
        } else {
            Response::error("Failed to register user", 500);
        }
    }

    public function login($request) {
        $body = $request['body'] ?? [];

        $email = trim($body['email'] ?? '');
        $password = trim($body['password'] ?? '');

        // Validate required fields
        if (empty($email) || empty($password)) {
            Response::error("Email and password are required fields", 400);
        }

        // Fetch user by email
        $user = $this->userModel->findByEmail($email);
        if (!$user) {
            Response::error("Invalid email or password", 401);
        }

        // Verify password using password_verify($password, $hashedPassword)
        if (!password_verify($password, $user['password'])) {
            Response::error("Invalid email or password", 401);
        }

        // Generate JWT Token
        $issuedAt = time();
        $expiryTime = $issuedAt + JWT_EXPIRY;

        $payload = [
            "user_id" => (int)$user['id'],
            "email" => $user['email'],
            "name" => $user['name'],
            "role" => "user",
            "iat" => $issuedAt,
            "exp" => $expiryTime
        ];

        $token = JWT::generateJWT($payload, JWT_SECRET);

        Response::success("Login successful", [
            "token" => $token,
            "token_type" => "Bearer",
            "expires_in" => JWT_EXPIRY,
            "expires_at" => date('Y-m-d H:i:s', $expiryTime),
            "user" => [
                "id" => (int)$user['id'],
                "name" => $user['name'],
                "email" => $user['email']
            ]
        ], 200);
    }
}
