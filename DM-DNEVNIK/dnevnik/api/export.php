<?php
session_start();
require_once __DIR__ . '/../helpers/db.php';

$isApi = false;
if (isset($_SERVER['HTTP_X_API_KEY']) && $_SERVER['HTTP_X_API_KEY'] === 'dnevnik-secret-key-2026') {
    $isApi = true;
} elseif (!isset($_SESSION['user_id']) || $_SESSION['role_id'] !== 2) {
    http_response_code(403);
    die('Доступ запрещён. Войдите как администратор.');
}

$pdo = db_connect();
$type   = $_GET['type'] ?? 'csv';
$status = (int)($_GET['status'] ?? 0);
$date   = $_GET['date'] ?? '';

$where  = "WHERE 1=1";
$params = [];
if ($status > 0) { $where .= " AND z.status_id = :status_id"; $params[':status_id'] = $status; }
if ($date !== '') { $where .= " AND z.data_zapisi = :data_zapisi"; $params[':data_zapisi'] = $date; }

$sql = "SELECT z.id_zayavki, z.data_zapisi, z.kolichestvo_chasov, z.soderzhanie,
               p.fio AS user_fio, p.login AS user_login,
               zad.zadanie AS zadanie_name,
               s.status AS status_name,
               ot.coment AS review_text, ot.zvezda AS review_stars
        FROM zayvka z
        LEFT JOIN polzovateli p ON z.polzovatelya_id = p.id_polzovatelya
        LEFT JOIN zadania zad ON z.zadaniya_id = zad.id_zadaniya
        LEFT JOIN statusi s ON z.status_id = s.id_statusi
        LEFT JOIN otziv ot ON z.otziv_id = ot.id_otziv
        $where ORDER BY z.id_zayavki DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$records = $stmt->fetchAll();
$filename = 'zayvki_' . date('Y-m-d_H-i-s');

if ($type === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '.csv"');
    $out = fopen('php://output', 'w');
    fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));
    fputcsv($out, ['№','Пользователь','Логин','Дата','Задание','Содержание','Часы','Статус','Отзыв','Оценка'], ';');
    foreach ($records as $r) {
        fputcsv($out, [
            (int)$r['id_zayavki'], $r['user_fio'] ?? '', $r['user_login'] ?? '',
            $r['data_zapisi'] ?? '', $r['zadanie_name'] ?? '', $r['soderzhanie'] ?? '',
            (int)$r['kolichestvo_chasov'], $r['status_name'] ?? '',
            $r['review_text'] ?? '', $r['review_stars'] ?? '',
        ], ';');
    }
    fclose($out);
    exit;
}

if ($type === 'excel') {
    header('Content-Type: application/vnd.ms-excel; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '.xls"');
    echo '<!DOCTYPE html><html><head><meta charset="utf-8"><title>Записи</title>';
    echo '<style>table{border-collapse:collapse;width:100%;font-family:Arial;}th,td{border:1px solid #999;padding:6px 8px;text-align:left;}th{background:#4472C4;color:#fff;}</style>';
    echo '</head><body><h2>Записи дневника практики</h2>';
    echo '<p>Дата выгрузки: ' . date('d.m.Y H:i') . '</p><table>';
    echo '<tr><th>№</th><th>Пользователь</th><th>Логин</th><th>Дата</th><th>Задание</th><th>Содержание</th><th>Часы</th><th>Статус</th><th>Отзыв</th><th>Оценка</th></tr>';
    foreach ($records as $r) {
        $stars = '';
        for ($i = 1; $i <= 5; $i++) $stars .= $i <= (int)($r['review_stars'] ?? 0) ? '★' : '☆';
        echo '<tr>';
        echo '<td>' . (int)$r['id_zayavki'] . '</td>';
        echo '<td>' . htmlspecialchars($r['user_fio'] ?? '') . '</td>';
        echo '<td>' . htmlspecialchars($r['user_login'] ?? '') . '</td>';
        echo '<td>' . htmlspecialchars($r['data_zapisi'] ?? '') . '</td>';
        echo '<td>' . htmlspecialchars($r['zadanie_name'] ?? '') . '</td>';
        echo '<td>' . htmlspecialchars($r['soderzhanie'] ?? '') . '</td>';
        echo '<td>' . (int)$r['kolichestvo_chasov'] . '</td>';
        echo '<td>' . htmlspecialchars($r['status_name'] ?? '') . '</td>';
        echo '<td>' . htmlspecialchars($r['review_text'] ?? '') . '</td>';
        echo '<td>' . $stars . '</td></tr>';
    }
    echo '</table><p>Всего записей: ' . count($records) . '</p></body></html>';
    exit;
}

if ($type === 'json') {
    header('Content-Type: application/json; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '.json"');
    echo json_encode([
        'exported_at' => date('Y-m-d H:i:s'),
        'total' => count($records),
        'filters' => ['status' => $status, 'date' => $date],
        'data' => $records,
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

http_response_code(400);
echo json_encode(['error' => 'Неверный тип. Допустимые: csv, excel, json'], JSON_UNESCAPED_UNICODE);