<?php

namespace App\Middleware;

use App\Helpers\JWT;
use App\Helpers\Response;

class AuthMiddleware {
    public static function handle(&$request) {
        $authHeader = null;

        if (isset($_SERVER['HTTP_AUTHORIZATION'])) {
            $authHeader = $_SERVER['HTTP_AUTHORIZATION'];
        } elseif (isset($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) {
            $authHeader = $_SERVER['REDIRECT_HTTP_AUTHORIZATION'];
        } elseif (function_exists('getallheaders')) {
            $headers = getallheaders();
            foreach ($headers as $key => $value) {
                if (strtolower($key) === 'authorization') {
                    $authHeader = $value;
                    break;
                }
            }
        }

        if (!$authHeader) {
            Response::error("Authorization token required", 401);
        }

        if (preg_match('/Bearer\s(\S+)/', $authHeader, $matches)) {
            $token = $matches[1];
        } else {
            $token = str_replace('Bearer ', '', $authHeader);
        }

        $token = trim($token);

        if (empty($token)) {
            Response::error("Bearer token is empty", 401);
        }

        $userData = JWT::verifyJWT($token, JWT_SECRET);

        if (!$userData) {
            Response::error("Invalid or expired token", 401);
        }

        // Attach authenticated user data to request
        $request['user'] = $userData;
    }
}
