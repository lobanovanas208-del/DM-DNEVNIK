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
$method = $_SERVER['REQUEST_METHOD'];
$id = (int)($_GET['id'] ?? 0);

if ($method === 'GET') {
    if ($id > 0) {
        $stmt = $pdo->prepare("SELECT z.*, p.fio, p.login, zad.zadanie, s.status, ot.coment AS review_text, ot.zvezda AS review_stars
                               FROM zayvka z
                               LEFT JOIN polzovateli p ON z.polzovatelya_id = p.id_polzovatelya
                               LEFT JOIN zadania zad ON z.zadaniya_id = zad.id_zadaniya
                               LEFT JOIN statusi s ON z.status_id = s.id_statusi
                               LEFT JOIN otziv ot ON z.otziv_id = ot.id_otziv
                               WHERE z.id_zayavki = :id");
        $stmt->execute([':id' => $id]);
        $record = $stmt->fetch();
        if (!$record) api_response(['error' => 'Не найдено'], 404);
        api_response($record);
    }

    $where = "WHERE 1=1"; $params = [];
    if (!empty($_GET['status_id'])) { $where .= " AND z.status_id = :s"; $params[':s'] = (int)$_GET['status_id']; }
    if (!empty($_GET['user_id']))   { $where .= " AND z.polzovatelya_id = :u"; $params[':u'] = (int)$_GET['user_id']; }

    $page = max(1, (int)($_GET['page'] ?? 1));
    $perPage = min(100, max(1, (int)($_GET['per_page'] ?? 20)));
    $offset = ($page - 1) * $perPage;

    $countStmt = $pdo->prepare("SELECT COUNT(*) AS cnt FROM zayvka z $where");
    $countStmt->execute($params);
    $total = (int)$countStmt->fetch()['cnt'];

    $sql = "SELECT z.id_zayavki, z.data_zapisi, z.kolichestvo_chasov, z.soderzhanie,
                   p.fio AS user_fio, p.login AS user_login,
                   zad.zadanie AS zadanie_name, s.status AS status_name,
                   ot.coment AS review_text, ot.zvezda AS review_stars
            FROM zayvka z
            LEFT JOIN polzovateli p ON z.polzovatelya_id = p.id_polzovatelya
            LEFT JOIN zadania zad ON z.zadaniya_id = zad.id_zadaniya
            LEFT JOIN statusi s ON z.status_id = s.id_statusi
            LEFT JOIN otziv ot ON z.otziv_id = ot.id_otziv
            $where ORDER BY z.id_zayavki DESC LIMIT $perPage OFFSET $offset";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    api_response([
        'data' => $stmt->fetchAll(),
        'pagination' => ['total' => $total, 'page' => $page, 'per_page' => $perPage, 'total_pages' => (int)ceil($total / $perPage)]
    ]);
}

if ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    if (!$input) api_response(['error' => 'Неверный JSON'], 400);
    $pid = (int)($input['polzovatelya_id'] ?? 0);
    $data = $input['data_zapisi'] ?? '';
    $zid = (int)($input['zadaniya_id'] ?? 0);
    $hours = (int)($input['kolichestvo_chasov'] ?? 0);
    $sod = $input['soderzhanie'] ?? '';
    $sid = (int)($input['status_id'] ?? 3);
    if ($pid <= 0 || $data === '' || $zid <= 0) api_response(['error' => 'Заполните обязательные поля'], 400);
    $stmt = $pdo->prepare("INSERT INTO zayvka (polzovatelya_id, data_zapisi, zadaniya_id, kolichestvo_chasov, soderzhanie, status_id, otziv_id)
                           VALUES (:u, :d, :z, :h, :s, :st, NULL)");
    $stmt->execute([':u' => $pid, ':d' => $data, ':z' => $zid, ':h' => $hours, ':s' => $sod, ':st' => $sid]);
    api_response(['id' => (int)$pdo->lastInsertId(), 'message' => 'Создано'], 201);
}

if ($method === 'PUT') {
    if ($id <= 0) api_response(['error' => 'Укажите ID'], 400);
    $input = json_decode(file_get_contents('php://input'), true);
    if (!$input) api_response(['error' => 'Неверный JSON'], 400);
    $fields = []; $params = [':id' => $id];
    if (isset($input['status_id'])) { $fields[] = "status_id = :st"; $params[':st'] = (int)$input['status_id']; }
    if (isset($input['kolichestvo_chasov'])) { $fields[] = "kolichestvo_chasov = :h"; $params[':h'] = (int)$input['kolichestvo_chasov']; }
    if (isset($input['soderzhanie'])) { $fields[] = "soderzhanie = :s"; $params[':s'] = $input['soderzhanie']; }
    if (empty($fields)) api_response(['error' => 'Нет данных'], 400);
    $stmt = $pdo->prepare("UPDATE zayvka SET " . implode(', ', $fields) . " WHERE id_zayavki = :id");
    $stmt->execute($params);
    api_response(['message' => 'Обновлено', 'affected' => $stmt->rowCount()]);
}

if ($method === 'DELETE') {
    if ($id <= 0) api_response(['error' => 'Укажите ID'], 400);
    $stmt = $pdo->prepare("SELECT otziv_id FROM zayvka WHERE id_zayavki = :id");
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch();
    if ($row && !empty($row['otziv_id']) && (int)$row['otziv_id'] > 0) {
        $pdo->prepare("DELETE FROM otziv WHERE id_otziv = :id")->execute([':id' => (int)$row['otziv_id']]);
    }
    $pdo->prepare("DELETE FROM zayvka WHERE id_zayavki = :id")->execute([':id' => $id]);
    api_response(['message' => 'Удалено']);
}

api_response(['error' => 'Метод не поддерживается'], 405);