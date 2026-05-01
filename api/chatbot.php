<?php
declare(strict_types=1);

require __DIR__ . '/../lib.php';

header('Content-Type: application/json; charset=utf-8');

try {
    $cfg = app_config();

    $raw = file_get_contents('php://input');
    $input = json_decode($raw ?: '', true);

    $message = is_array($input) ? trim((string)($input['message'] ?? '')) : '';
    $context = is_array($input) ? ($input['context'] ?? []) : [];

    if ($message === '') {
        http_response_code(422);
        echo json_encode([
            'success' => false,
            'error' => 'Message vide.'
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    $normalize = static function (string $text): string {
    return function_exists('mb_strtolower')
        ? mb_strtolower($text, 'UTF-8')
        : strtolower($text);
};

$mentionsCurrentPro = static function (string $msg): bool {
    $t = strtolower($msg);

    return str_contains($t, 'ce professionnel')
        || str_contains($t, 'ce prestataire')
        || str_contains($t, 'ce menuisier')
        || str_contains($t, 'ce plombier')
        || str_contains($t, 'ce mécanicien')
        || str_contains($t, 'lui')
        || str_contains($t, 'elle')
        || str_contains($t, 'ses tarifs')
        || str_contains($t, 'sa disponibilité')
        || str_contains($t, 'sa description')
        || str_contains($t, 'son prix')
        || str_contains($t, 'son tarif');
};

$fallback = static function (string $msg, array $context) use ($normalize, $mentionsCurrentPro): string {
    $text = $normalize($msg);

    if (str_contains($text, 'réserv') || str_contains($text, 'reservation')) {
        return 'Pour réserver, choisis un professionnel, sélectionne une date et valide le formulaire de réservation.';
    }

    if (str_contains($text, 'tarif') || str_contains($text, 'prix')) {
        return 'Les tarifs sont visibles sur les cartes des professionnels et dans leurs fiches.';
    }

    if (str_contains($text, 'disponibil')) {
        return 'Les disponibilités sont affichées dans la fiche du professionnel.';
    }

    if (str_contains($text, 'admin')) {
        return 'L’espace admin permet d’ajouter, modifier et supprimer les professionnels et de gérer les réservations.';
    }

    if (str_contains($text, 'employ')) {
        return 'L’espace employé permet de consulter son planning et ses réservations.';
    }

    if (str_contains($text, 'client')) {
        return 'L’espace client permet de rechercher un professionnel et de réserver un créneau.';
    }

    if (!empty($context['professional']) && is_array($context['professional']) && $mentionsCurrentPro($msg)) {
        $p = $context['professional'];
        return 'Le professionnel sélectionné est ' . ($p['name'] ?? 'inconnu') . ', spécialisé en ' . ($p['profession'] ?? 'service') . '.';
    }

    return 'Je peux aider pour la recherche, les tarifs, la disponibilité et la réservation sur HelpMe.';
};
    $apiKey = trim((string)($cfg['mistral_api_key'] ?? ''));
    $model = trim((string)($cfg['mistral_model'] ?? 'mistral-small-latest'));
    $apiUrl = trim((string)($cfg['mistral_api_url'] ?? 'https://api.mistral.ai/v1/chat/completions'));

    if ($apiKey === '') {
        echo json_encode([
            'success' => true,
            'reply' => $fallback($message, $context),
            'mode' => 'fallback',
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    $messages = [
        [
            'role' => 'system',
            'content' => "Tu es l'assistant officiel du site HelpMe. Réponds en français, de manière claire, courte et utile. Tu aides les utilisateurs à comprendre le site, les professionnels, les disponibilités, les tarifs, les réservations et les espaces admin, employé, client. Si la question n'est pas liée au site, reste bref et redirige vers HelpMe."
        ],
    ];

    if (!empty($context['professional']) && is_array($context['professional'])) {
        $messages[] = [
            'role' => 'system',
            'content' => 'Contexte professionnel: ' . json_encode($context['professional'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ];
    }

    $messages[] = ['role' => 'user', 'content' => $message];

    $payload = json_encode([
        'model' => $model,
        'messages' => $messages,
        'temperature' => 0.3,
        'max_tokens' => 250,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

    if ($payload === false) {
        echo json_encode([
            'success' => true,
            'reply' => $fallback($message, $context),
            'mode' => 'fallback',
            'error' => 'Impossible de préparer la requête.'
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    if (!function_exists('curl_init')) {
        echo json_encode([
            'success' => true,
            'reply' => $fallback($message, $context),
            'mode' => 'fallback',
            'error' => 'cURL indisponible'
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    $ch = curl_init($apiUrl);
    if ($ch === false) {
        echo json_encode([
            'success' => true,
            'reply' => $fallback($message, $context),
            'mode' => 'fallback',
            'error' => 'Impossible d’initialiser cURL.'
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $payload,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer ' . $apiKey,
            'Content-Type: application/json',
            'Accept: application/json',
        ],
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 30,
    ]);

    $response = curl_exec($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlErr = curl_error($ch);
    curl_close($ch);

    if ($response === false || $httpCode >= 400) {
        error_log('Chatbot API error HTTP ' . $httpCode . ': ' . ($curlErr ?: (string)$response));
        echo json_encode([
            'success' => true,
            'reply' => $fallback($message, $context),
            'mode' => 'fallback',
            'httpCode' => $httpCode,
            'error' => $curlErr ?: 'Erreur API',
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    $data = json_decode($response, true);
    if (!is_array($data)) {
        echo json_encode([
            'success' => true,
            'reply' => $fallback($message, $context),
            'mode' => 'fallback',
            'error' => 'Réponse JSON invalide.',
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    $reply = $data['choices'][0]['message']['content'] ?? '';
    if (!is_string($reply) || trim($reply) === '') {
        $reply = $fallback($message, $context);
    }

    echo json_encode([
        'success' => true,
        'reply' => $reply,
        'mode' => 'mistral',
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (Throwable $e) {
    error_log('Chatbot fatal error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Erreur serveur.'
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}