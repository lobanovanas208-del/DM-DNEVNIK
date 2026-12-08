<?php
/**
 * Простая проверка API-ключа (для защиты endpoints)
 * Ключ хранится в константе API_KEY
 */

define('API_KEY', 'dnevnik-secret-key-2026');

function check_api_key() {
    $key = $_SERVER['HTTP_X_API_KEY'] ?? $_GET['api_key'] ?? '';
    if ($key !== API_KEY) {
        http_response_code(401);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['error' => 'Неверный API-ключ'], JSON_UNESCAPED_UNICODE);
        exit;
    }
}

function api_response($data, $code = 200) {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, X-API-Key');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

function api_error($message, $code = 400) {
    api_response(['error' => $message], $code);
}