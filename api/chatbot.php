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
    $history = is_array($input) && isset($input['history']) && is_array($input['history']) ? $input['history'] : [];

    if ($message === '') {
        http_response_code(422);
        echo json_encode([
            'success' => false,
            'error' => 'Message vide.'
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    $normalize = static function (string $text): string {
        $text = trim($text);
        if ($text === '') {
            return '';
        }

        $ascii = function_exists('iconv')
            ? @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text)
            : $text;

        $ascii = is_string($ascii) ? $ascii : $text;

        return strtolower($ascii);
    };

    $compactProfessional = static function (array $p): array {
        return [
            'id' => isset($p['id']) ? (int)$p['id'] : null,
            'name' => (string)($p['name'] ?? ''),
            'profession' => (string)($p['profession'] ?? ''),
            'price' => isset($p['price']) ? (float)$p['price'] : null,
            'location' => (string)($p['location'] ?? ''),
            'rating' => isset($p['rating']) ? (float)$p['rating'] : null,
            'phone' => (string)($p['phone'] ?? ''),
            'description' => (string)($p['description'] ?? ''),
            'availability' => isset($p['availability']) && is_array($p['availability'])
                ? array_values($p['availability'])
                : [],
        ];
    };

    $normalizedMessage = $normalize($message);

    $professionMap = [
        'plombier' => 'Plomberie',
        'plomberie' => 'Plomberie',

        'menuisier' => 'Menuiserie',
        'menuiserie' => 'Menuiserie',

        'mecanicien' => 'Mécanique',
        'mecanique' => 'Mécanique',

        'electricien' => 'Électricité',
        'electricite' => 'Électricité',

        'peintre' => 'Peinture',
        'peinture' => 'Peinture',

        'jardinier' => 'Jardinage',
        'jardinage' => 'Jardinage',

        'climatisation' => 'Climatisation',

        'macon' => 'Maçonnerie',
        'maconnerie' => 'Maçonnerie',
    ];

    $detectedCategory = '';
    foreach ($professionMap as $keyword => $category) {
        if (str_contains($normalizedMessage, $keyword)) {
            $detectedCategory = $category;
            break;
        }
    }

    $stopWords = [
        'je', 'cherche', 'un', 'une', 'des', 'le', 'la', 'les',
        'de', 'du', 'pour', 'avec', 'dans', 'sur', 'svp', 'veux',
        'voudrais', 'trouve', 'trouver', 'qui', 'est', 'quoi', 'comment'
    ];

    $searchQuery = '';
    if ($detectedCategory === '') {
        $words = preg_split('/\s+/u', $message) ?: [];

        foreach ($words as $word) {
            $word = trim($word);
            $wordNorm = $normalize($word);

            if ($wordNorm === '') {
                continue;
            }

            if (strlen($wordNorm) >= 3 && !in_array($wordNorm, $stopWords, true)) {
                $searchQuery .= $word . ' ';
            }
        }

        $searchQuery = trim($searchQuery);
    }

    $dbMatches = get_professionals([
        'search' => $searchQuery,
        'category' => $detectedCategory,
        'maxPrice' => null,
    ]);

    $selectedProfessional = (!empty($context['professional']) && is_array($context['professional']))
        ? $compactProfessional($context['professional'])
        : null;

    $currentProfessionals = [];
    if (!empty($context['currentProfessionals']) && is_array($context['currentProfessionals'])) {
        foreach ($context['currentProfessionals'] as $p) {
            if (is_array($p)) {
                $currentProfessionals[] = $compactProfessional($p);
            }
        }
    }

    $seen = [];
    $matches = [];

    $addMatch = static function (array $p) use (&$seen, &$matches): void {
        $key = (string)($p['id'] ?? (($p['name'] ?? '') . '|' . ($p['profession'] ?? '')));
        if ($key === '' || isset($seen[$key])) {
            return;
        }
        $seen[$key] = true;
        $matches[] = $p;
    };

    if ($selectedProfessional) {
        $addMatch($selectedProfessional);
    }

    foreach ($currentProfessionals as $p) {
        $addMatch($p);
    }

    foreach ($dbMatches as $p) {
        $addMatch($compactProfessional($p));
    }

    $matches = array_slice($matches, 0, 5);

    $fallback = static function (string $msg, array $ctx, array $matches) use ($normalize): string {
        $text = $normalize($msg);

        if (str_contains($text, 'reserv') || str_contains($text, 'book')) {
            $name = '';
            if (!empty($ctx['professional']) && is_array($ctx['professional'])) {
                $name = (string)($ctx['professional']['name'] ?? '');
            } elseif (!empty($matches[0]['name'])) {
                $name = (string)$matches[0]['name'];
            }

            if ($name !== '') {
                return "Pour réserver, choisis la date et l'heure dans le formulaire puis valide la demande.";
            }

            return "Pour réserver, choisis un professionnel, sélectionne une date et une heure, puis valide le formulaire.";
        }

        if (str_contains($text, 'plomb')) {
            $filtered = array_values(array_filter($matches, static function ($p) {
                return isset($p['profession']) && stripos((string)$p['profession'], 'plomb') !== false;
            }));

            if (!empty($filtered)) {
                $lines = [];

                foreach (array_slice($filtered, 0, 3) as $p) {
                    $name = (string)($p['name'] ?? 'Inconnu');
                    $profession = (string)($p['profession'] ?? 'Service');
                    $price = number_format((float)($p['price'] ?? 0), 2);
                    $rating = number_format((float)($p['rating'] ?? 0), 1);
                    $availability = isset($p['availability']) && is_array($p['availability'])
                        ? implode(', ', $p['availability'])
                        : 'Non précisée';
                    $description = trim((string)($p['description'] ?? ''));

                    $lines[] =
                        "• {$name}\n" .
                        "Métier : {$profession}\n" .
                        "Tarif : {$price} TND\n" .
                        "Note : {$rating}/5\n" .
                        "Disponibilité : {$availability}\n" .
                        "Description : {$description}";
                }

                return "Voici les plombiers trouvés :\n\n" . implode("\n\n", $lines);
            }

            return "Aucun plombier trouvé actuellement.";
        }

        if (str_contains($text, 'menuis')) {
            $filtered = array_values(array_filter($matches, static function ($p) {
                return isset($p['profession']) && stripos((string)$p['profession'], 'menuis') !== false;
            }));

            if (!empty($filtered)) {
                $lines = [];

                foreach (array_slice($filtered, 0, 3) as $p) {
                    $name = (string)($p['name'] ?? 'Inconnu');
                    $profession = (string)($p['profession'] ?? 'Service');
                    $price = number_format((float)($p['price'] ?? 0), 2);
                    $rating = number_format((float)($p['rating'] ?? 0), 1);
                    $availability = isset($p['availability']) && is_array($p['availability'])
                        ? implode(', ', $p['availability'])
                        : 'Non précisée';
                    $description = trim((string)($p['description'] ?? ''));

                    $lines[] =
                        "• {$name}\n" .
                        "Métier : {$profession}\n" .
                        "Tarif : {$price} TND\n" .
                        "Note : {$rating}/5\n" .
                        "Disponibilité : {$availability}\n" .
                        "Description : {$description}";
                }

                return "Voici les menuisiers trouvés :\n\n" . implode("\n\n", $lines);
            }

            return "Aucun menuisier trouvé actuellement.";
        }

        if (str_contains($text, 'elect') || str_contains($text, 'elec')) {
            $filtered = array_values(array_filter($matches, static function ($p) {
                return isset($p['profession']) && stripos((string)$p['profession'], 'elect') !== false;
            }));

            if (!empty($filtered)) {
                $lines = [];

                foreach (array_slice($filtered, 0, 3) as $p) {
                    $name = (string)($p['name'] ?? 'Inconnu');
                    $profession = (string)($p['profession'] ?? 'Service');
                    $price = number_format((float)($p['price'] ?? 0), 2);
                    $rating = number_format((float)($p['rating'] ?? 0), 1);
                    $availability = isset($p['availability']) && is_array($p['availability'])
                        ? implode(', ', $p['availability'])
                        : 'Non précisée';
                    $description = trim((string)($p['description'] ?? ''));

                    $lines[] =
                        "• {$name}\n" .
                        "Métier : {$profession}\n" .
                        "Tarif : {$price} TND\n" .
                        "Note : {$rating}/5\n" .
                        "Disponibilité : {$availability}\n" .
                        "Description : {$description}";
                }

                return "Voici les électriciens trouvés :\n\n" . implode("\n\n", $lines);
            }

            return "Aucun électricien trouvé actuellement.";
        }

        if (str_contains($text, 'tarif') || str_contains($text, 'prix')) {
            if (!empty($matches)) {
                $lines = [];

                foreach (array_slice($matches, 0, 3) as $p) {
                    $name = (string)($p['name'] ?? 'Inconnu');
                    $profession = (string)($p['profession'] ?? 'Service');
                    $price = number_format((float)($p['price'] ?? 0), 2);
                    $rating = number_format((float)($p['rating'] ?? 0), 1);
                    $availability = isset($p['availability']) && is_array($p['availability'])
                        ? implode(', ', $p['availability'])
                        : 'Non précisée';
                    $description = trim((string)($p['description'] ?? ''));

                    $lines[] =
                        "• {$name}\n" .
                        "Métier : {$profession}\n" .
                        "Tarif : {$price} TND\n" .
                        "Note : {$rating}/5\n" .
                        "Disponibilité : {$availability}\n" .
                        "Description : {$description}";
                }

                return "Voici les professionnels trouvés :\n\n" . implode("\n\n", $lines);
            }

            return 'Les tarifs sont visibles sur les cartes des professionnels et dans leurs fiches.';
        }

        if (str_contains($text, 'disponibil')) {
            if (!empty($matches)) {
                $lines = [];

                foreach (array_slice($matches, 0, 3) as $p) {
                    $name = (string)($p['name'] ?? 'Inconnu');
                    $profession = (string)($p['profession'] ?? 'Service');
                    $price = number_format((float)($p['price'] ?? 0), 2);
                    $rating = number_format((float)($p['rating'] ?? 0), 1);
                    $availability = isset($p['availability']) && is_array($p['availability'])
                        ? implode(', ', $p['availability'])
                        : 'Non précisée';
                    $description = trim((string)($p['description'] ?? ''));

                    $lines[] =
                        "• {$name}\n" .
                        "Métier : {$profession}\n" .
                        "Tarif : {$price} TND\n" .
                        "Note : {$rating}/5\n" .
                        "Disponibilité : {$availability}\n" .
                        "Description : {$description}";
                }

                return "Voici les professionnels trouvés :\n\n" . implode("\n\n", $lines);
            }

            return 'Les disponibilités sont affichées dans la fiche du professionnel.';
        }

        if (str_contains($text, 'admin')) {
            return 'L’espace admin permet d’ajouter, modifier et supprimer les professionnels, puis de gérer les réservations.';
        }

        if (str_contains($text, 'employ')) {
            return 'L’espace employé permet de consulter son planning et ses réservations.';
        }

        if (str_contains($text, 'client')) {
            return 'L’espace client permet de rechercher un professionnel et de réserver un créneau.';
        }

        if (!empty($matches)) {
            $lines = [];

            foreach (array_slice($matches, 0, 3) as $p) {
                $name = (string)($p['name'] ?? 'Inconnu');
                $profession = (string)($p['profession'] ?? 'Service');
                $price = number_format((float)($p['price'] ?? 0), 2);
                $rating = number_format((float)($p['rating'] ?? 0), 1);
                $availability = isset($p['availability']) && is_array($p['availability'])
                    ? implode(', ', $p['availability'])
                    : 'Non précisée';
                $description = trim((string)($p['description'] ?? ''));

                $lines[] =
                    "• {$name}\n" .
                    "Métier : {$profession}\n" .
                    "Tarif : {$price} TND\n" .
                    "Note : {$rating}/5\n" .
                    "Disponibilité : {$availability}\n" .
                    "Description : {$description}";
            }

            return "Voici les professionnels trouvés :\n\n" . implode("\n\n", $lines);
        }

        return 'Je peux aider pour la recherche, les tarifs, la disponibilité et la réservation sur HelpMe.';
    };

    $apiKey = trim((string)($cfg['mistral_api_key'] ?? ''));
    $model = trim((string)($cfg['mistral_model'] ?? 'mistral-small-latest'));
    $apiUrl = trim((string)($cfg['mistral_api_url'] ?? 'https://api.mistral.ai/v1/chat/completions'));

    $siteContext = [
        'site_name' => (string)($cfg['site_name'] ?? 'HelpMe'),
        'currency' => (string)($cfg['currency'] ?? 'TND'),
        'selected_professional' => $selectedProfessional,
        'top_matches' => array_slice(array_map($compactProfessional, $dbMatches), 0, 5),
        'recent_history' => array_slice(array_values(array_filter(array_map(static function ($m) {
            if (!is_array($m)) {
                return null;
            }
            $role = (string)($m['role'] ?? '');
            $content = trim((string)($m['content'] ?? ''));
            if ($role === '' || $content === '') {
                return null;
            }
            return ['role' => $role, 'content' => $content];
        }, $history))), -6),
    ];

    $seen = [];
    $matches = [];

    $addMatch = static function (array $p) use (&$seen, &$matches): void {
        $key = (string)($p['id'] ?? (($p['name'] ?? '') . '|' . ($p['profession'] ?? '')));
        if ($key === '' || isset($seen[$key])) {
            return;
        }
        $seen[$key] = true;
        $matches[] = $p;
    };

    if ($selectedProfessional) {
        $addMatch($selectedProfessional);
    }

    foreach ($currentProfessionals as $p) {
        $addMatch($p);
    }

    foreach ($dbMatches as $p) {
        $addMatch($compactProfessional($p));
    }

    $matches = array_slice($matches, 0, 5);

    if ($apiKey === '') {
        echo json_encode([
            'success' => true,
            'reply' => $fallback($message, $context, $matches),
            'mode' => 'fallback',
            'data' => $siteContext,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    $messages = [
        [
            'role' => 'system',
            'content' =>
                "Tu es l'assistant officiel du site HelpMe. " .
                "Réponds en français avec des réponses utiles, concrètes et précises. " .
                "Utilise uniquement les données fournies dans le contexte du site. " .
                "Si une information n'est pas dans les données, dis-le clairement au lieu d'inventer. " .
                "Si l'utilisateur demande une réservation, explique la procédure avec le formulaire. " .
                "Si l'utilisateur demande un professionnel précis, utilise le meilleur résultat parmi les données fournies. " .
                "Retourne uniquement un objet JSON valide avec les clés: reply, found_professional, next_step, confidence."
        ],
        [
            'role' => 'user',
            'content' => json_encode([
                'user_message' => $message,
                'site_context' => $siteContext,
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ],
    ];

    $payload = json_encode([
        'model' => $model,
        'messages' => $messages,
        'temperature' => 0.2,
        'max_tokens' => 450,
        'response_format' => ['type' => 'json_object'],
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

    if ($payload === false) {
        echo json_encode([
            'success' => true,
            'reply' => $fallback($message, $context, $matches),
            'mode' => 'fallback',
            'error' => 'Impossible de préparer la requête.',
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    if (!function_exists('curl_init')) {
        echo json_encode([
            'success' => true,
            'reply' => $fallback($message, $context, $matches),
            'mode' => 'fallback',
            'error' => 'cURL indisponible',
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    $ch = curl_init($apiUrl);
    if ($ch === false) {
        echo json_encode([
            'success' => true,
            'reply' => $fallback($message, $context, $matches),
            'mode' => 'fallback',
            'error' => 'Impossible d’initialiser cURL.',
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
        CURLOPT_TIMEOUT => 40,
    ]);

    $response = curl_exec($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlErr = curl_error($ch);
    curl_close($ch);

    if ($response === false || $httpCode >= 400) {
        error_log('Chatbot API error HTTP ' . $httpCode . ': ' . ($curlErr ?: (string)$response));
        echo json_encode([
            'success' => true,
            'reply' => $fallback($message, $context, $matches),
            'mode' => 'fallback',
            'httpCode' => $httpCode,
            'error' => $curlErr ?: 'Erreur API',
            'data' => $siteContext,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    $data = json_decode($response, true);

    if (!is_array($data)) {
        echo json_encode([
            'success' => true,
            'reply' => $fallback($message, $context, $matches),
            'mode' => 'fallback',
            'error' => 'Réponse JSON invalide.',
            'data' => $siteContext,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    $content = (string)($data['choices'][0]['message']['content'] ?? '');
    $parsed = json_decode($content, true);

    if (is_array($parsed)) {
        $reply = trim((string)($parsed['reply'] ?? ''));
        if ($reply === '') {
            $reply = $fallback($message, $context, $matches);
        }

        echo json_encode([
            'success' => true,
            'reply' => $reply,
            'mode' => 'mistral',
            'found_professional' => $parsed['found_professional'] ?? null,
            'next_step' => $parsed['next_step'] ?? null,
            'confidence' => $parsed['confidence'] ?? null,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    echo json_encode([
        'success' => true,
        'reply' => $fallback($message, $context, $matches),
        'mode' => 'fallback',
        'error' => 'Le modèle n’a pas renvoyé de JSON exploitable.',
        'data' => $siteContext,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (Throwable $e) {
    error_log('Chatbot fatal error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Erreur serveur.',
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}