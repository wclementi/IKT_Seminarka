<?php

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

$mode = getenv('APP_MODE') ?: 'safe';
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$dbPath = '/tmp/lab.db';

function respond(int $status, array $payload): void
{
    http_response_code($status);
    echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";
    exit;
}

if ($path === '/status') {
    respond(200, [
        'status' => 'ok',
        'service' => 'seminar-catalog-api',
        'mode' => $mode,
    ]);
}

if ($path === '/items') {
    $category = $_GET['category'] ?? '';

    try {
        $pdo = new PDO('sqlite:' . $dbPath);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        if ($mode === 'vulnerable') {
            // INTENTIONALLY VULNERABLE (for isolated seminar demo only):
            // Untrusted query input is concatenated directly into SQL.
            $sql = "SELECT id, name, category, price, note FROM items WHERE is_public = 1 AND category = '$category'";
            $rows = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);

            respond(200, [
                'mode' => 'vulnerable',
                'query_executed' => $sql,
                'count' => count($rows),
                'items' => $rows,
            ]);
        }

        // SAFE IMPLEMENTATION:
        // 1) Allowlist check for expected catalog categories
        $allowedCategories = ['books', 'hardware'];
        if (!in_array($category, $allowedCategories, true)) {
            respond(400, [
                'mode' => 'safe',
                'error' => 'Invalid category parameter.',
            ]);
        }

        // 2) Parameterized query (prepared statement) prevents SQL alteration
        $stmt = $pdo->prepare(
            'SELECT id, name, category, price, note FROM items WHERE is_public = 1 AND category = :category'
        );
        $stmt->execute([':category' => $category]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        respond(200, [
            'mode' => 'safe',
            'count' => count($rows),
            'items' => $rows,
        ]);
    } catch (PDOException $e) {
        if ($mode === 'vulnerable') {
            // INTENTIONALLY VERBOSE: leaks raw database error details
            respond(500, [
                'mode' => 'vulnerable',
                'error' => $e->getMessage(),
            ]);
        }

        // SAFE: generic client-facing error (log details server-side instead)
        error_log('Database error: ' . $e->getMessage());
        respond(500, [
            'mode' => 'safe',
            'error' => 'Internal server error.',
        ]);
    }
}

respond(404, [
    'error' => 'Not found',
    'endpoints' => ['/status', '/items?category=books|hardware'],
]);
