<?php
// 只允许网站本身的 HTTPS 来源携带会话凭证。
$allowed_origins = ['https://person.ltd', 'https://www.person.ltd'];
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
header('Vary: Origin');
if (in_array($origin, $allowed_origins, true)) {
    header('Access-Control-Allow-Origin: ' . $origin);
    header('Access-Control-Allow-Credentials: true');
}
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// 只有明确请求 sample=1 时才返回固定的演示数据，且不访问数据库。
if (isset($_GET['sample']) && $_GET['sample'] === '1') {
    echo json_encode(['code' => 200, 'sample' => true, 'data' => [[
        'id' => 1,
        'user_id' => 'U004',
        'event_time' => date('Y-m-d H:i:s'),
        'location' => 'cam1',
        'confidence' => 0.95,
        'status' => 'fall'
    ]]], JSON_UNESCAPED_UNICODE);
    exit;
}

// 归属只能来自当前登录会话，不能使用请求传入的 user_id。
$session_ok = session_start(['read_and_close' => true]);
header('Cache-Control: no-store, private');
$user_id = $_SESSION['user_id'] ?? null;
$username = $_SESSION['username'] ?? '';
if (!$session_ok || !(is_int($user_id) || is_string($user_id))
    || !preg_match('/^[1-9][0-9]*$/D', (string)$user_id)) {
    http_response_code(401);
    echo json_encode(['code' => 401, 'error' => '请先登录'], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    require_once __DIR__ . '/db_config.php';
    $db = fall_db_config();
    $dsn = "mysql:host={$db['host']};port={$db['port']};dbname={$db['dbname']};charset=utf8mb4";
    $pdo = new PDO($dsn, $db['user'], $db['pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false
    ]);

    // 必须存在明确的 user_id 归属列；缺失或查询失败时直接报错，禁止查询全部记录。
    $limit = isset($_GET['limit']) && is_scalar($_GET['limit']) ? (int)$_GET['limit'] : 50;
    $limit = max(1, min(1000, $limit));
    $stmt = $pdo->prepare('SELECT * FROM fall_events WHERE user_id = :user_id ORDER BY id DESC LIMIT :limit');
    $stmt->bindValue(':user_id', (string)$user_id, PDO::PARAM_STR);
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();

    // 只返回照护记录页面需要的字段，不返回视频路径、姿态详情等原始数据。
    $records = array_map(static function ($row) {
        return [
            'id' => $row['id'] ?? $row['event_id'] ?? $row['eid'] ?? null,
            'user_id' => $row['user_id'],
            'event_time' => $row['event_time'] ?? $row['time'] ?? $row['created_at'] ?? '',
            'location' => $row['location'] ?? $row['camera'] ?? $row['location_id'] ?? '',
            'confidence' => $row['confidence'] ?? $row['score'] ?? null,
            'status' => $row['status'] ?? $row['state'] ?? $row['result'] ?? ''
        ];
    }, $stmt->fetchAll());
    echo json_encode(['code' => 200, 'data' => $records], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);

} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['code' => 500, 'error' => '记录查询失败，请检查服务器配置和用户归属字段'], JSON_UNESCAPED_UNICODE);
}
