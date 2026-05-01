<?php
declare(strict_types=1);

require __DIR__ . '/../lib.php';

header('Content-Type: application/json; charset=utf-8');

try {
    $user = require_login(['client']);

    $raw = file_get_contents('php://input');
    $input = json_decode($raw ?: '', true);

    if (!is_array($input)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Données invalides.'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    $professionalId = (int)($input['professionalId'] ?? 0);
    $date = trim((string)($input['reservationDate'] ?? ''));
    $time = trim((string)($input['reservationTime'] ?? ''));
    $note = trim((string)($input['note'] ?? ''));

    if ($professionalId <= 0 || $date === '' || $time === '') {
        http_response_code(422);
        echo json_encode(['success' => false, 'error' => 'Champs obligatoires manquants.'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    $professional = get_professional($professionalId);
    if (!$professional) {
        http_response_code(404);
        echo json_encode(['success' => false, 'error' => 'Professionnel introuvable.'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    $duplicate = db()->prepare('
        SELECT COUNT(*) 
        FROM reservations
        WHERE professional_id = ? AND reservation_date = ? AND reservation_time = ? AND status <> "cancelled"
    ');
    $duplicate->execute([$professionalId, $date, $time]);

    if ((int)$duplicate->fetchColumn() > 0) {
        http_response_code(409);
        echo json_encode(['success' => false, 'error' => 'Ce créneau est déjà réservé.'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    create_reservation((int)$user['id'], $professionalId, $date, $time, $note);

    echo json_encode([
        'success' => true,
        'message' => 'Réservation enregistrée avec succès.',
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Erreur serveur.',
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}
