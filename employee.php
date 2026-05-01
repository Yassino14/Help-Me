<?php
declare(strict_types=1);
require __DIR__ . '/lib.php';
$user = require_login(['employee']);
$page_title = 'Espace employé';

$professional = null;
$schedule = [];
if (!empty($user['professional_id'])) {
    $professional = get_professional((int)$user['professional_id']);
    $schedule = get_reservations_for_professional((int)$user['professional_id']);
}

include __DIR__ . '/includes/header.php';
?>
<section class="section container">
    <div class="section-head">
        <div>
            <span class="eyebrow">Employé</span>
            <h1>Bonjour <?= e($user['name']) ?></h1>
        </div>
        <p>Consultez votre planning et vos réservations liées à votre profil.</p>
    </div>

    <div class="stats-grid">
        <div class="stat-box"><strong><?= count($schedule) ?></strong><span>Réservations liées</span></div>
        <div class="stat-box"><strong><?= $professional ? e($professional['profession']) : '—' ?></strong><span>Métier</span></div>
    </div>
</section>

<section class="section container">
    <div class="section-head">
        <div>
            <span class="eyebrow">Planning</span>
            <h2>Mon emploi du temps</h2>
        </div>
    </div>

    <?php if (!$professional): ?>
        <div class="notice">Aucun professionnel associé à ce compte employé.</div>
    <?php else: ?>
        <div class="selected-card">
            <h3><?= e($professional['name']) ?></h3>
            <p><?= e($professional['profession']) ?> — <?= e($professional['location']) ?></p>
            <div class="meta-row">
                <span class="meta-pill"><i class="fa-solid fa-calendar-days"></i> <?= e(implode(', ', $professional['availability'] ?? [])) ?></span>
                <span class="meta-pill"><i class="fa-solid fa-phone"></i> <?= e($professional['phone']) ?></span>
            </div>
        </div>

        <div class="table-card">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Client</th>
                        <th>Date</th>
                        <th>Heure</th>
                        <th>Statut</th>
                        <th>Note</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($schedule as $r): ?>
                    <tr>
                        <td><?= e($r['client_name']) ?></td>
                        <td><?= e($r['reservation_date']) ?></td>
                        <td><?= e(substr((string)$r['reservation_time'], 0, 5)) ?></td>
                        <td><span class="badge badge-<?= e($r['status']) ?>"><?= e($r['status']) ?></span></td>
                        <td><?= e((string)($r['note'] ?? '')) ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$schedule): ?>
                    <tr><td colspan="5">Aucune réservation planifiée.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
