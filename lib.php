<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

function app_config(): array {
    static $config = null;
    if ($config === null) {
        $config = require __DIR__ . '/config.php';
        date_default_timezone_set((string)($config['timezone'] ?? 'UTC'));
    }
    return $config;
}

function db(): PDO {
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $cfg = app_config();
    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=%s',
        $cfg['db_host'],
        $cfg['db_port'],
        $cfg['db_name'],
        $cfg['db_charset']
    );

    $pdo = new PDO($dsn, (string)$cfg['db_user'], (string)$cfg['db_pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    return $pdo;
}

function e(?string $value): string {
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

function current_user(): ?array {
    return $_SESSION['user'] ?? null;
}

function login_user(array $user): void {
    $_SESSION['user'] = [
        'id' => (int)$user['id'],
        'name' => (string)$user['name'],
        'email' => (string)$user['email'],
        'role' => (string)$user['role'],
        'professional_id' => isset($user['professional_id']) ? (int)$user['professional_id'] : null,
    ];
}

function logout_user(): void {
    unset($_SESSION['user']);
}

function require_login(?array $roles = null): array {
    $user = current_user();
    if (!$user) {
        header('Location: login.php');
        exit;
    }
    if ($roles !== null && !in_array($user['role'], $roles, true)) {
        http_response_code(403);
        echo 'Accès refusé.';
        exit;
    }
    return $user;
}

function redirect_by_role(array $user): void {
    switch ($user['role']) {
        case 'admin':
            header('Location: admin.php');
            break;
        case 'employee':
            header('Location: employee.php');
            break;
        default:
            header('Location: client.php');
            break;
    }
    exit;
}

function fetch_user_by_email(string $email): ?array {
    $stmt = db()->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    return $user ?: null;
}

function authenticate_user(string $email, string $password): ?array {
    $user = fetch_user_by_email($email);
    if (!$user) {
        return null;
    }
    if (!password_verify($password, (string)$user['password'])) {
        return null;
    }
    return $user;
}

function register_client(string $name, string $email, string $password): ?array {
    if (fetch_user_by_email($email)) {
        return null;
    }

    $stmt = db()->prepare('INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)');
    $stmt->execute([
        $name,
        $email,
        password_hash($password, PASSWORD_DEFAULT),
        'client',
    ]);

    return [
        'id' => (int)db()->lastInsertId(),
        'name' => $name,
        'email' => $email,
        'role' => 'client',
        'professional_id' => null,
    ];
}

function next_like_query(string $search): string {
    return '%' . str_replace(['%', '_'], ['\%', '\_'], $search) . '%';
}

function get_professionals(array $filters = []): array {
    $sql = 'SELECT * FROM professionals WHERE 1=1';
    $params = [];

    if (!empty($filters['search'])) {
        $sql .= ' AND (name LIKE ? OR profession LIKE ? OR description LIKE ? OR location LIKE ?)';
        $q = next_like_query((string)$filters['search']);
        $params = array_merge($params, [$q, $q, $q, $q]);
    }

    if (!empty($filters['category'])) {
        $sql .= ' AND profession = ?';
        $params[] = (string)$filters['category'];
    }

    if (!empty($filters['maxPrice'])) {
        $sql .= ' AND price <= ?';
        $params[] = (float)$filters['maxPrice'];
    }

    $sql .= ' ORDER BY rating DESC, name ASC';

    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    foreach ($rows as &$row) {
        $availability = $row['availability'] ?? '[]';
        $decoded = json_decode((string)$availability, true);
        $row['availability'] = is_array($decoded) ? $decoded : [];
        $row['price'] = (float)$row['price'];
        $row['rating'] = (float)$row['rating'];
    }

    return $rows;
}

function get_professional(int $id): ?array {
    $stmt = db()->prepare('SELECT * FROM professionals WHERE id = ? LIMIT 1');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if (!$row) {
        return null;
    }
    $decoded = json_decode((string)($row['availability'] ?? '[]'), true);
    $row['availability'] = is_array($decoded) ? $decoded : [];
    $row['price'] = (float)$row['price'];
    $row['rating'] = (float)$row['rating'];
    return $row;
}

function add_professional(array $data): int {
    $stmt = db()->prepare('
        INSERT INTO professionals (name, profession, description, price, location, phone, rating, availability)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ');
    $stmt->execute([
        $data['name'],
        $data['profession'],
        $data['description'],
        $data['price'],
        $data['location'],
        $data['phone'],
        $data['rating'],
        json_encode($data['availability'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
    ]);
    return (int)db()->lastInsertId();
}

function update_professional(int $id, array $data): bool {
    $stmt = db()->prepare('
        UPDATE professionals
        SET name = ?, profession = ?, description = ?, price = ?, location = ?, phone = ?, rating = ?, availability = ?
        WHERE id = ?
    ');
    return $stmt->execute([
        $data['name'],
        $data['profession'],
        $data['description'],
        $data['price'],
        $data['location'],
        $data['phone'],
        $data['rating'],
        json_encode($data['availability'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        $id,
    ]);
}

function delete_professional(int $id): bool {
    $stmt = db()->prepare('DELETE FROM professionals WHERE id = ?');
    return $stmt->execute([$id]);
}

function get_reservations_for_client(int $clientId): array {
    $stmt = db()->prepare('
        SELECT r.*, p.name AS professional_name, p.profession
        FROM reservations r
        INNER JOIN professionals p ON p.id = r.professional_id
        WHERE r.client_id = ?
        ORDER BY r.reservation_date DESC, r.reservation_time DESC
    ');
    $stmt->execute([$clientId]);
    return $stmt->fetchAll();
}

function get_reservations_for_professional(int $professionalId): array {
    $stmt = db()->prepare('
        SELECT r.*, u.name AS client_name, u.email AS client_email, p.name AS professional_name
        FROM reservations r
        INNER JOIN users u ON u.id = r.client_id
        INNER JOIN professionals p ON p.id = r.professional_id
        WHERE r.professional_id = ?
        ORDER BY r.reservation_date DESC, r.reservation_time DESC
    ');
    $stmt->execute([$professionalId]);
    return $stmt->fetchAll();
}

function get_all_reservations(): array {
    $stmt = db()->query('
        SELECT r.*, u.name AS client_name, u.email AS client_email, p.name AS professional_name, p.profession
        FROM reservations r
        INNER JOIN users u ON u.id = r.client_id
        INNER JOIN professionals p ON p.id = r.professional_id
        ORDER BY r.reservation_date DESC, r.reservation_time DESC
    ');
    return $stmt->fetchAll();
}

function create_reservation(int $clientId, int $professionalId, string $date, string $time, string $note = ''): int {
    $stmt = db()->prepare('
        INSERT INTO reservations (client_id, professional_id, reservation_date, reservation_time, note, status)
        VALUES (?, ?, ?, ?, ?, ?)
    ');
    $stmt->execute([
        $clientId,
        $professionalId,
        $date,
        $time,
        $note,
        'pending',
    ]);
    return (int)db()->lastInsertId();
}

function update_reservation_status(int $reservationId, string $status): bool {
    $allowed = ['pending', 'confirmed', 'cancelled'];
    if (!in_array($status, $allowed, true)) {
        return false;
    }
    $stmt = db()->prepare('UPDATE reservations SET status = ? WHERE id = ?');
    return $stmt->execute([$status, $reservationId]);
}

function count_rows(string $table): int {
    return (int)db()->query("SELECT COUNT(*) FROM {$table}")->fetchColumn();
}

function get_dashboard_stats(): array {
    return [
        'professionals' => count_rows('professionals'),
        'reservations' => count_rows('reservations'),
        'clients' => (int)db()->query("SELECT COUNT(*) FROM users WHERE role = 'client'")->fetchColumn(),
        'employees' => (int)db()->query("SELECT COUNT(*) FROM users WHERE role = 'employee'")->fetchColumn(),
    ];
}

function normalize_availability_input(string $raw): array {
    $parts = preg_split('/[;,\n]+/u', $raw) ?: [];
    $parts = array_map(static fn($v) => trim((string)$v), $parts);
    return array_values(array_filter($parts, static fn($v) => $v !== ''));
}

function ensure_post(): void {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        http_response_code(405);
        echo 'Méthode non autorisée.';
        exit;
    }
}

function page_title(string $title = ''): string {
    $site = app_config()['site_name'] ?? 'HelpMe';
    return $title !== '' ? $site . ' — ' . $title : $site;
}
