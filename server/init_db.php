<?php

$dbPath = '/tmp/lab.db';
if (file_exists($dbPath)) {
    unlink($dbPath);
}

$pdo = new PDO('sqlite:' . $dbPath);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$pdo->exec('
    CREATE TABLE items (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        name TEXT NOT NULL,
        category TEXT NOT NULL,
        price REAL NOT NULL,
        is_public INTEGER NOT NULL DEFAULT 1,
        note TEXT NOT NULL
    )
');

$seedRows = [
    ['Network Fundamentals', 'books', 29.90, 1, 'Public catalog item'],
    ['HTTP Protocol Guide', 'books', 24.50, 1, 'Public catalog item'],
    ['Cat6 Patch Cable 2m', 'hardware', 7.99, 1, 'Public catalog item'],
    ['USB-C Gigabit Adapter', 'hardware', 19.95, 1, 'Public catalog item'],
    ['Draft Pricing Sheet Q1', 'internal', 0.00, 0, 'RESTRICTED_DUMMY_RECORD: internal draft'],
    ['Unannounced Product X', 'internal', 0.00, 0, 'RESTRICTED_DUMMY_RECORD: unreleased item'],
];

$stmt = $pdo->prepare('
    INSERT INTO items (name, category, price, is_public, note)
    VALUES (:name, :category, :price, :is_public, :note)
');

foreach ($seedRows as [$name, $category, $price, $isPublic, $note]) {
    $stmt->execute([
        ':name' => $name,
        ':category' => $category,
        ':price' => $price,
        ':is_public' => $isPublic,
        ':note' => $note,
    ]);
}

echo "Initialized SQLite database at {$dbPath}\n";
