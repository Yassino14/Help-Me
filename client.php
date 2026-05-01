<?php
declare(strict_types=1);
require __DIR__ . '/lib.php';
$user = require_login(['client']);
$page_title = 'Espace client';
$reservations = get_reservations_for_client((int)$user['id']);
include __DIR__ . '/includes/header.php';
?>
<section class="section container">
    <div class="section-head">
        <div>
            <span class="eyebrow">Client</span>
            <h1>Bonjour <?= e($user['name']) ?></h1>
        </div>
        <p>Recherchez un professionnel et suivez vos réservations.</p>
    </div>

    <div class="stats-grid">
        <div class="stat-box"><strong><?= count($reservations) ?></strong><span>Mes réservations</span></div>
        <div class="stat-box"><strong><?= count(get_professionals()) ?></strong><span>Professionnels</span></div>
    </div>
</section>

<section class="section container" id="professionals">
    <div class="section-head">
        <div>
            <span class="eyebrow">Recherche</span>
            <h2>Professionnels disponibles</h2>
        </div>
    </div>
    <div class="filters reveal">
        <input id="searchInput" class="input" type="text" placeholder="Rechercher...">
        <select id="categoryFilter" class="input">
            <option value="">Toutes les catégories</option>
            <option>Mécanique</option>
            <option>Plomberie</option>
            <option>Maçonnerie</option>
            <option>Menuiserie</option>
            <option>Électricité</option>
            <option>Peinture</option>
            <option>Climatisation</option>
            <option>Jardinage</option>
        </select>
        <select id="availabilityFilter" class="input">
            <option value="">Toute disponibilité</option>
            <option value="Lundi">Lundi</option>
            <option value="Mardi">Mardi</option>
            <option value="Mercredi">Mercredi</option>
            <option value="Jeudi">Jeudi</option>
            <option value="Vendredi">Vendredi</option>
            <option value="Samedi">Samedi</option>
            <option value="Dimanche">Dimanche</option>
        </select>
        <label class="range-wrap">
            <span>Prix max: <strong id="priceValue">500</strong> TND</span>
            <input id="priceFilter" type="range" min="0" max="500" value="500">
        </label>
    </div>
    <div class="results-bar">
        <span id="resultsCount">0 professionnel(s) trouvé(s)</span>
    </div>
    <div class="grid professional-grid" id="professionalsGrid"></div>
    <template id="professionalTemplate">
        <article class="pro-card reveal">
            <div class="pro-top">
                <div>
                    <h3></h3>
                    <p class="profession"></p>
                </div>
                <div class="rating"><i class="fa-solid fa-star"></i> <span></span></div>
            </div>
            <p class="description"></p>
            <div class="meta-row"></div>
            <div class="availability"></div>
            <div class="card-actions">
                <button class="btn btn-primary select-btn" type="button">Sélectionner</button>
                <a class="btn btn-ghost call-btn" href="#">Appeler</a>
            </div>
        </article>
    </template>
</section>

<section class="section container" id="reservation">
    <div class="section-head">
        <div>
            <span class="eyebrow">Réservation</span>
            <h2>Votre demande</h2>
        </div>
    </div>
    <div class="reservation-layout">
        <div class="selected-card reveal">
            <h3 id="selectedProTitle">Aucun professionnel sélectionné</h3>
            <p id="selectedProInfo">Choisissez un professionnel dans la liste.</p>
            <div id="selectedProDetails" class="meta-row"></div>
        </div>
        <form id="reservationForm" class="form-card reveal">
            <input type="hidden" name="professionalId" id="professionalIdInput">
            <input type="hidden" name="professionalName" id="professionalNameInput">
            <div class="form-grid">
                <div>
                    <label>Nom du client</label>
                    <input class="input" type="text" name="clientName" value="<?= e($user['name']) ?>" readonly>
                </div>
                <div>
                    <label>Email</label>
                    <input class="input" type="email" name="clientEmail" value="<?= e($user['email']) ?>" readonly>
                </div>
                <div>
                    <label>Date</label>
                    <input class="input" type="date" name="reservationDate" required>
                </div>
                <div>
                    <label>Heure</label>
                    <input class="input" type="time" name="reservationTime" required>
                </div>
            </div>
            <div>
                <label>Message / détail</label>
                <textarea class="input" name="note" rows="4" placeholder="Décrire brièvement le besoin..."></textarea>
            </div>
            <button class="btn btn-primary" type="submit">Confirmer la réservation</button>
            <p id="reservationMessage" class="message"></p>
        </form>
    </div>
</section>

<section class="section container">
    <div class="section-head">
        <div>
            <span class="eyebrow">Historique</span>
            <h2>Mes réservations</h2>
        </div>
    </div>
    <div class="table-card">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Professionnel</th>
                    <th>Date</th>
                    <th>Heure</th>
                    <th>Statut</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($reservations as $r): ?>
                <tr>
                    <td><?= e($r['professional_name'] . ' — ' . $r['profession']) ?></td>
                    <td><?= e($r['reservation_date']) ?></td>
                    <td><?= e(substr((string)$r['reservation_time'], 0, 5)) ?></td>
                    <td><span class="badge badge-<?= e($r['status']) ?>"><?= e($r['status']) ?></span></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$reservations): ?>
                <tr><td colspan="4">Aucune réservation pour le moment.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
