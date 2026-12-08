<?php
require_once __DIR__ . '/../helpers/db.php';

define('API_KEY', 'dnevnik-secret-key-2026');
$key = $_SERVER['HTTP_X_API_KEY'] ?? $_GET['api_key'] ?? '';
if ($key !== API_KEY) {
    http_response_code(401);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => 'Неверный API-ключ'], JSON_UNESCAPED_UNICODE);
    exit;
}

function api_response($data, $code = 200) {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Access-Control-Allow-Origin: *');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

$pdo = db_connect();
$id = (int)($_GET['id'] ?? 0);

if ($id > 0) {
    $stmt = $pdo->prepare("SELECT u.*, r.rol AS role_name FROM polzovateli u LEFT JOIN roli r ON u.role_id = r.id_roli WHERE u.id_polzovatelya = :id");
    $stmt->execute([':id' => $id]);
    $user = $stmt->fetch();
    if (!$user) api_response(['error' => 'Не найден'], 404);
    api_response($user);
}

$where = "WHERE 1=1"; $params = [];
if (!empty($_GET['role_id'])) { $where .= " AND u.role_id = :r"; $params[':r'] = (int)$_GET['role_id']; }
if (!empty($_GET['search'])) { $where .= " AND (u.fio LIKE :s1 OR u.login LIKE :s2)"; $params[':s1'] = '%'.$_GET['search'].'%'; $params[':s2'] = '%'.$_GET['search'].'%'; }

$sql = "SELECT u.id_polzovatelya, u.login, u.fio, u.phone, u.email, r.rol AS role_name
        FROM polzovateli u LEFT JOIN roli r ON u.role_id = r.id_roli $where ORDER BY u.id_polzovatelya DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();
api_response(['data' => $users, 'total' => count($users)]);