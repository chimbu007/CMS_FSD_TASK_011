<?php

namespace App\Helpers;

class Response {
    public static function json($data, $statusCode = 200) {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data);
        exit;
    }

    public static function success($message = "Success", $data = null, $statusCode = 200) {
        $response = [
            "status" => true,
            "message" => $message
        ];
        if ($data !== null) {
            $response["data"] = $data;
        }
        self::json($response, $statusCode);
    }

    public static function error($message = "Error", $statusCode = 400, $errors = null) {
        $response = [
            "status" => false,
            "message" => $message
        ];
        if ($errors !== null) {
            $response["errors"] = $errors;
        }
        self::json($response, $statusCode);
    }
}
