<?php
declare(strict_types=1);

require __DIR__ . '/../lib.php';

header('Content-Type: application/json; charset=utf-8');

try {
    $filters = [
        'search' => trim((string)($_GET['search'] ?? '')),
        'category' => trim((string)($_GET['category'] ?? '')),
        'maxPrice' => $_GET['maxPrice'] ?? null,
    ];

    if ($filters['maxPrice'] === '' || $filters['maxPrice'] === null) {
        unset($filters['maxPrice']);
    }

    $items = get_professionals($filters);

    echo json_encode([
        'success' => true,
        'items' => $items,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Erreur serveur.',
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}
