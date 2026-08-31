<?php

namespace App\Middleware;

use App\Helpers\Response;

class JsonMiddleware {
    public static function handle(&$request) {
        // Set response header Content-Type: application/json
        header('Content-Type: application/json; charset=utf-8');

        $method = $_SERVER['REQUEST_METHOD'];

        // Require application/json Content-Type and non-empty valid JSON for POST, PUT, PATCH
        if (in_array($method, ['POST', 'PUT', 'PATCH'])) {
            $contentType = $_SERVER['CONTENT_TYPE'] ?? $_SERVER['HTTP_CONTENT_TYPE'] ?? '';

            if (strpos(strtolower($contentType), 'application/json') === false) {
                Response::error("Content-Type must be application/json", 400);
            }

            $rawInput = file_get_contents('php://input');

            if (empty(trim($rawInput))) {
                Response::error("Request body cannot be empty for " . $method . " requests", 400);
            }

            $decoded = json_decode($rawInput, true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                Response::error("Invalid JSON payload: " . json_last_error_msg(), 400);
            }

            // Attach decoded body to request
            $request['body'] = $decoded;
        } else {
            $request['body'] = [];
        }
    }
}
