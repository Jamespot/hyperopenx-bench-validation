<?php
$host = '2401:5180:71::b';
$port = 7032;
$user = 'softinst272959';
$pass = 'myPassword1234';
$db   = 'db_softinst_272959';

$action = $_GET['action'] ?? 'read';

try {
    $pdo = new PDO("mysql:host=[$host];port=$port;dbname=$db", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_TIMEOUT => 5,
    ]);

    switch ($action) {
        case 'init':
            $pdo->exec("CREATE TABLE IF NOT EXISTS bench (
                id INT AUTO_INCREMENT PRIMARY KEY,
                val VARCHAR(255),
                num INT,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )");
            echo json_encode(['status' => 'ok', 'action' => 'init']);
            break;

        case 'write':
            $stmt = $pdo->prepare("INSERT INTO bench (val, num) VALUES (:val, :num)");
            $stmt->execute([
                ':val' => bin2hex(random_bytes(16)),
                ':num' => random_int(1, 100000),
            ]);
            echo json_encode(['status' => 'ok', 'action' => 'write', 'id' => $pdo->lastInsertId()]);
            break;

        case 'read':
            $stmt = $pdo->query("SELECT * FROM bench ORDER BY RAND() LIMIT 10");
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode(['status' => 'ok', 'action' => 'read', 'count' => count($rows)]);
            break;

        case 'mixed':
            $pdo->prepare("INSERT INTO bench (val, num) VALUES (:val, :num)")->execute([
                ':val' => bin2hex(random_bytes(16)),
                ':num' => random_int(1, 100000),
            ]);
            $rows = $pdo->query("SELECT COUNT(*) as c FROM bench")->fetch(PDO::FETCH_ASSOC);
            echo json_encode(['status' => 'ok', 'action' => 'mixed', 'total' => $rows['c']]);
            break;

        default:
            echo json_encode(['status' => 'error', 'message' => 'unknown action']);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
