<?php
declare(strict_types=1);
require __DIR__ . '/lib.php';
$user = require_login(['admin']);
$page_title = 'Espace admin';

$flash = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string)($_POST['action'] ?? '');

    try {
        if ($action === 'save_professional') {
            $id = (int)($_POST['id'] ?? 0);
            $data = [
                'name' => trim((string)($_POST['name'] ?? '')),
                'profession' => trim((string)($_POST['profession'] ?? '')),
                'description' => trim((string)($_POST['description'] ?? '')),
                'price' => (float)($_POST['price'] ?? 0),
                'location' => trim((string)($_POST['location'] ?? '')),
                'phone' => trim((string)($_POST['phone'] ?? '')),
                'rating' => (float)($_POST['rating'] ?? 0),
                'availability' => normalize_availability_input((string)($_POST['availability'] ?? '')),
            ];

            if ($data['name'] === '' || $data['profession'] === '') {
                throw new RuntimeException('Nom et métier obligatoires.');
            }

            if ($id > 0) {
                update_professional($id, $data);
                $flash = 'Professionnel modifié.';
            } else {
                add_professional($data);
                $flash = 'Professionnel ajouté.';
            }
        }

        if ($action === 'delete_professional') {
            $id = (int)($_POST['id'] ?? 0);
            if ($id > 0) {
                delete_professional($id);
                $flash = 'Professionnel supprimé.';
            }
        }

        if ($action === 'update_reservation') {
            $id = (int)($_POST['id'] ?? 0);
            $status = (string)($_POST['status'] ?? 'pending');
            if (!update_reservation_status($id, $status)) {
                throw new RuntimeException('Statut invalide.');
            }
            $flash = 'Réservation mise à jour.';
        }
    } catch (Throwable $e) {
        $error = $e->getMessage();
    }
}

$editProfessional = null;
if (isset($_GET['edit'])) {
    $editProfessional = get_professional((int)$_GET['edit']);
}

$professionals = get_professionals();
$reservations = get_all_reservations();
$stats = get_dashboard_stats();

include __DIR__ . '/includes/header.php';
?>
<section class="section container">
    <div class="section-head">
        <div>
            <span class="eyebrow">Admin</span>
            <h1>Bonjour <?= e($user['name']) ?></h1>
        </div>
        <p>Ajouter, modifier, supprimer des professionnels et gérer les réservations.</p>
    </div>

    <?php if ($flash): ?><div class="notice success"><?= e($flash) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="notice error"><?= e($error) ?></div><?php endif; ?>

    <div class="stats-grid">
        <div class="stat-box"><strong><?= (int)$stats['professionals'] ?></strong><span>Professionnels</span></div>
        <div class="stat-box"><strong><?= (int)$stats['reservations'] ?></strong><span>Réservations</span></div>
        <div class="stat-box"><strong><?= (int)$stats['clients'] ?></strong><span>Clients</span></div>
        <div class="stat-box"><strong><?= (int)$stats['employees'] ?></strong><span>Employés</span></div>
    </div>
</section>

<section class="section container">
    <div class="section-head">
        <div>
            <span class="eyebrow">Gestion</span>
            <h2><?= $editProfessional ? 'Modifier un professionnel' : 'Ajouter un professionnel' ?></h2>
        </div>
    </div>

    <form class="form-card" method="post">
        <input type="hidden" name="action" value="save_professional">
        <input type="hidden" name="id" value="<?= e((string)($editProfessional['id'] ?? '')) ?>">
        <div class="form-grid">
            <div><label>Nom</label><input class="input" name="name" value="<?= e($editProfessional['name'] ?? '') ?>" required></div>
            <div><label>Métier</label><input class="input" name="profession" value="<?= e($editProfessional['profession'] ?? '') ?>" required></div>
            <div><label>Prix (TND)</label><input class="input" type="number" step="0.01" name="price" value="<?= e((string)($editProfessional['price'] ?? '0')) ?>"></div>
            <div><label>Téléphone</label><input class="input" name="phone" value="<?= e($editProfessional['phone'] ?? '') ?>"></div>
            <div><label>Ville / zone</label><input class="input" name="location" value="<?= e($editProfessional['location'] ?? '') ?>"></div>
            <div><label>Note</label><input class="input" type="number" step="0.1" min="0" max="5" name="rating" value="<?= e((string)($editProfessional['rating'] ?? '0')) ?>"></div>
        </div>
        <div>
            <label>Description</label>
            <textarea class="input" name="description" rows="4"><?= e($editProfessional['description'] ?? '') ?></textarea>
        </div>
        <div>
            <label>Disponibilité (séparée par virgule ou ligne)</label>
            <textarea class="input" name="availability" rows="3"><?= e(isset($editProfessional['availability']) ? implode(', ', $editProfessional['availability']) : '') ?></textarea>
        </div>
        <button class="btn btn-primary" type="submit"><?= $editProfessional ? 'Mettre à jour' : 'Ajouter' ?></button>
        <?php if ($editProfessional): ?><a class="btn btn-ghost" href="admin.php">Annuler</a><?php endif; ?>
    </form>
</section>

<section class="section container">
    <div class="section-head">
        <div>
            <span class="eyebrow">Professionnels</span>
            <h2>Liste actuelle</h2>
        </div>
    </div>
    <div class="table-card">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Nom</th>
                    <th>Métier</th>
                    <th>Prix</th>
                    <th>Ville</th>
                    <th>Disponibilité</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($professionals as $p): ?>
                <tr>
                    <td><?= e($p['name']) ?></td>
                    <td><?= e($p['profession']) ?></td>
                    <td><?= e(number_format((float)$p['price'], 2)) ?> TND</td>
                    <td><?= e($p['location']) ?></td>
                    <td><?= e(implode(', ', $p['availability'] ?? [])) ?></td>
                    <td class="row-actions">
                        <a class="btn btn-small btn-ghost" href="admin.php?edit=<?= (int)$p['id'] ?>">Modifier</a>
                        <form method="post" onsubmit="return confirm('Supprimer ce professionnel ?');">
                            <input type="hidden" name="action" value="delete_professional">
                            <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                            <button class="btn btn-small btn-danger" type="submit">Supprimer</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$professionals): ?>
                <tr><td colspan="6">Aucun professionnel enregistré.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<section class="section container">
    <div class="section-head">
        <div>
            <span class="eyebrow">Réservations</span>
            <h2>Gestion des demandes</h2>
        </div>
    </div>
    <div class="table-card">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Client</th>
                    <th>Professionnel</th>
                    <th>Date</th>
                    <th>Heure</th>
                    <th>Statut</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($reservations as $r): ?>
                <tr>
                    <td><?= e($r['client_name']) ?></td>
                    <td><?= e($r['professional_name']) ?> — <?= e($r['profession']) ?></td>
                    <td><?= e($r['reservation_date']) ?></td>
                    <td><?= e(substr((string)$r['reservation_time'], 0, 5)) ?></td>
                    <td><span class="badge badge-<?= e($r['status']) ?>"><?= e($r['status']) ?></span></td>
                    <td>
                        <form method="post" class="inline-form">
                            <input type="hidden" name="action" value="update_reservation">
                            <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                            <select class="input input-small" name="status">
                                <option value="pending" <?= $r['status'] === 'pending' ? 'selected' : '' ?>>pending</option>
                                <option value="confirmed" <?= $r['status'] === 'confirmed' ? 'selected' : '' ?>>confirmed</option>
                                <option value="cancelled" <?= $r['status'] === 'cancelled' ? 'selected' : '' ?>>cancelled</option>
                            </select>
                            <button class="btn btn-small btn-primary" type="submit">Mettre à jour</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$reservations): ?>
                <tr><td colspan="6">Aucune réservation.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
