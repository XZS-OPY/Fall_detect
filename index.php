<?php
header("Content-Type: application/json;charset=utf-8");

try {
    require_once __DIR__ . '/db_config.php';
    $db = fall_db_config();
    $dsn = "mysql:host={$db['host']};port={$db['port']};dbname={$db['dbname']};charset=utf8mb4";
    $pdo = new PDO($dsn, $db['user'], $db['pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);

    // 查询最新50条
    $sql = "SELECT * FROM fall_events ORDER BY id DESC LIMIT 50";
    $stmt = $pdo->query($sql);

    $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    // 归一化字段名，兼容不同表结构
    $normalized = array_map(function($row) {
        return [
            'id' => $row['id'] ?? $row['event_id'] ?? $row['eid'] ?? null,
            'user_id' => $row['user_id'] ?? $row['uid'] ?? $row['user'] ?? '',
            'event_time' => $row['event_time'] ?? $row['time'] ?? $row['created_at'] ?? '',
            'location' => $row['location'] ?? $row['camera'] ?? $row['location_id'] ?? '',
            'confidence' => isset($row['confidence']) ? $row['confidence'] : (isset($row['score']) ? $row['score'] : null),
            'status' => $row['status'] ?? $row['state'] ?? $row['result'] ?? ''
        ];
    }, $data);

    echo json_encode([
        "code" => 200,
        "data" => $normalized
    ]);

} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        "code" => 500,
        "error" => "数据库连接失败，请检查服务器配置"
    ]);
}
?>
