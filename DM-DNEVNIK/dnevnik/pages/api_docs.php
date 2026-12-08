<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] !== 2) {
    header('Location: auth.php');
    exit;
}

$title       = 'Дневник практики — API Документация';
$page_title  = 'API Документация';
$breadcrumbs = ['Главная' => 'index.php', 'Админ-панель' => 'admin.php', 'API' => ''];
$nav_buttons = [
    ['title' => 'Админ-панель', 'url' => 'admin.php', 'active' => false],
    ['title' => 'Выход',        'url' => 'logout.php', 'active' => false],
];

$testResult = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['test_endpoint'])) {
    $endpoint = $_POST['test_endpoint'];
    $method   = $_POST['method'] ?? 'GET';
    $apiKey   = 'dnevnik-secret-key-2026';
    $baseUrl  = 'http://' . $_SERVER['HTTP_HOST'] . '/DM-DNEVNIK/dnevnik/api';

    $ch = curl_init();
    $url = $baseUrl . $endpoint;
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['X-API-Key: ' . $apiKey, 'Content-Type: application/json']);

    if ($method === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $_POST['post_data'] ?? '{}');
    } elseif ($method === 'PUT') {
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'PUT');
        curl_setopt($ch, CURLOPT_POSTFIELDS, $_POST['put_data'] ?? '{}');
    } elseif ($method === 'DELETE') {
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'DELETE');
    }

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error    = curl_error($ch);
    curl_close($ch);

    $testResult = ['method' => $method, 'url' => $url, 'code' => $httpCode, 'response' => $response, 'error' => $error];
}

ob_start();
?>
<section class="api-docs-page">

    <div class="api-header">
        <h2>🔌 REST API Дневника практики</h2>
        <p>API-ключ: <code>dnevnik-secret-key-2026</code></p>
        <p>Базовый URL: <code>http://<?= $_SERVER['HTTP_HOST'] ?>/DM-DNEVNIK/dnevnik/api</code></p>
    </div>

    <?php if ($testResult): ?>
        <div class="test-result">
            <h3>🧪 Результат тестирования</h3>
            <div class="result-info">
                <span class="method-badge method-<?= strtolower($testResult['method']) ?>"><?= $testResult['method'] ?></span>
                <code><?= htmlspecialchars($testResult['url']) ?></code>
                <span class="status-code status-<?= $testResult['code'] >= 200 && $testResult['code'] < 300 ? 'ok' : 'error' ?>">HTTP <?= $testResult['code'] ?></span>
            </div>
            <?php if ($testResult['error']): ?>
                <div class="error-message">❌ <?= htmlspecialchars($testResult['error']) ?></div>
            <?php endif; ?>
            <pre class="result-json"><?= htmlspecialchars($testResult['response']) ?></pre>
        </div>
    <?php endif; ?>

    <div class="endpoint-card">
        <div class="endpoint-header">
            <span class="method-badge method-get">GET</span>
            <code>/records.php</code>
            <span class="endpoint-desc">Получить список записей</span>
        </div>
        <div class="endpoint-body">
            <p><strong>Параметры:</strong> <code>page</code>, <code>per_page</code>, <code>status_id</code>, <code>user_id</code></p>
            <form method="POST" action="api_docs.php" class="test-form">
                <input type="hidden" name="test_endpoint" value="/records.php?page=1&per_page=10">
                <input type="hidden" name="method" value="GET">
                <button type="submit" class="btn-test">🧪 Попробовать</button>
            </form>
        </div>
    </div>

    <div class="endpoint-card">
        <div class="endpoint-header">
            <span class="method-badge method-get">GET</span>
            <code>/records.php?id=1</code>
            <span class="endpoint-desc">Получить одну запись по ID</span>
        </div>
        <div class="endpoint-body">
            <form method="POST" action="api_docs.php" class="test-form">
                <input type="hidden" name="test_endpoint" value="/records.php?id=1">
                <input type="hidden" name="method" value="GET">
                <button type="submit" class="btn-test">🧪 Попробовать</button>
            </form>
        </div>
    </div>

    <div class="endpoint-card">
        <div class="endpoint-header">
            <span class="method-badge method-post">POST</span>
            <code>/records.php</code>
            <span class="endpoint-desc">Создать новую запись</span>
        </div>
        <div class="endpoint-body">
            <pre>{
  "polzovatelya_id": 2,
  "data_zapisi": "2026-12-08",
  "zadaniya_id": 1,
  "kolichestvo_chasov": 8,
  "soderzhanie": "Тест через API",
  "status_id": 3
}</pre>
            <form method="POST" action="api_docs.php" class="test-form">
                <input type="hidden" name="test_endpoint" value="/records.php">
                <input type="hidden" name="method" value="POST">
                <textarea name="post_data" rows="6">{
  "polzovatelya_id": 2,
  "data_zapisi": "2026-12-08",
  "zadaniya_id": 1,
  "kolichestvo_chasov": 8,
  "soderzhanie": "Тест через API",
  "status_id": 3
}</textarea>
                <button type="submit" class="btn-test btn-post">🧪 Попробовать</button>
            </form>
        </div>
    </div>

    <div class="endpoint-card">
        <div class="endpoint-header">
            <span class="method-badge method-put">PUT</span>
            <code>/records.php?id=1</code>
            <span class="endpoint-desc">Обновить запись</span>
        </div>
        <div class="endpoint-body">
            <form method="POST" action="api_docs.php" class="test-form">
                <input type="hidden" name="test_endpoint" value="/records.php?id=1">
                <input type="hidden" name="method" value="PUT">
                <textarea name="put_data" rows="3">{ "status_id": 1 }</textarea>
                <button type="submit" class="btn-test btn-put">🧪 Попробовать</button>
            </form>
        </div>
    </div>

    <div class="endpoint-card">
        <div class="endpoint-header">
            <span class="method-badge method-delete">DELETE</span>
            <code>/records.php?id=999</code>
            <span class="endpoint-desc">Удалить запись</span>
        </div>
        <div class="endpoint-body">
            <form method="POST" action="api_docs.php" class="test-form">
                <input type="hidden" name="test_endpoint" value="/records.php?id=999">
                <input type="hidden" name="method" value="DELETE">
                <button type="submit" class="btn-test btn-delete">🧪 Попробовать</button>
            </form>
        </div>
    </div>

    <div class="endpoint-card">
        <div class="endpoint-header">
            <span class="method-badge method-get">GET</span>
            <code>/users.php</code>
            <span class="endpoint-desc">Получить список пользователей</span>
        </div>
        <div class="endpoint-body">
            <form method="POST" action="api_docs.php" class="test-form">
                <input type="hidden" name="test_endpoint" value="/users.php">
                <input type="hidden" name="method" value="GET">
                <button type="submit" class="btn-test">🧪 Попробовать</button>
            </form>
        </div>
    </div>

    <div class="endpoint-card">
        <div class="endpoint-header">
            <span class="method-badge method-get">GET</span>
            <code>/export.php?type=csv</code>
            <span class="endpoint-desc">Экспорт данных</span>
        </div>
        <div class="endpoint-body">
            <div class="direct-links">
                <a href="/DM-DNEVNIK/dnevnik/api/export.php?type=csv" class="btn-export btn-csv" target="_blank">📊 Скачать CSV</a>
                <a href="/DM-DNEVNIK/dnevnik/api/export.php?type=excel" class="btn-export btn-excel" target="_blank">📗 Скачать Excel</a>
                <a href="/DM-DNEVNIK/dnevnik/api/export.php?type=json" class="btn-export btn-json" target="_blank">📋 Скачать JSON</a>
            </div>
        </div>
    </div>

    <div class="endpoint-card examples-card">
        <h3>💻 Примеры использования</h3>
        <div class="example-block">
            <h4>curl — получить записи</h4>
            <pre>curl -H "X-API-Key: dnevnik-secret-key-2026" \
     "http://localhost/DM-DNEVNIK/dnevnik/api/records.php"</pre>
        </div>
        <div class="example-block">
            <h4>JavaScript (fetch)</h4>
            <pre>fetch('http://localhost/DM-DNEVNIK/dnevnik/api/records.php', {
  headers: { 'X-API-Key': 'dnevnik-secret-key-2026' }
}).then(r => r.json()).then(data => console.log(data));</pre>
        </div>
        <div class="example-block">
            <h4>Python</h4>
            <pre>import requests
r = requests.get(
    'http://localhost/DM-DNEVNIK/dnevnik/api/records.php',
    headers={'X-API-Key': 'dnevnik-secret-key-2026'}
)
print(r.json())</pre>
        </div>
    </div>

</section>
<?php
$content = ob_get_clean();
require __DIR__ . '/layout.php';