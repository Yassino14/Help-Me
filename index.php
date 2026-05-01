<?php
declare(strict_types=1);
require __DIR__ . '/lib.php';
$page_title = 'Accueil';
$stats = get_dashboard_stats();
include __DIR__ . '/includes/header.php';
?>
<section class="hero">
    <div class="container hero-grid">
        <div>
            <span class="eyebrow">Plateforme de services à domicile</span>
            <h1>Trouvez un professionnel, comparez son tarif et réservez une visite en quelques clics.</h1>
            <p class="lead">
                HelpMe met en relation les clients avec des mécaniciens, plombiers, maçons, menuisiers et autres artisans.
                Le site est responsive, simple et conçu pour une expérience claire.
            </p>
            <div class="hero-actions">
                <a class="btn btn-primary" href="#professionals">Chercher un professionnel</a>
                <a class="btn btn-ghost" href="#reservation">Réserver maintenant</a>
            </div>
            <div class="stat-row">
                <div class="stat-card"><strong><?= (int)$stats['professionals'] ?></strong><span>Professionnels</span></div>
                <div class="stat-card"><strong><?= (int)$stats['reservations'] ?></strong><span>Réservations</span></div>
                <div class="stat-card"><strong><?= (int)$stats['clients'] ?></strong><span>Clients</span></div>
            </div>
        </div>
        <div class="hero-panel">
            <div class="panel-card">
                <div class="panel-icon"><i class="fa-solid fa-screwdriver-wrench"></i></div>
                <h3>Recherche intelligente</h3>
                <p>Filtrer par métier, disponibilité et budget.</p>
            </div>
            <div class="panel-card">
                <div class="panel-icon"><i class="fa-solid fa-calendar-check"></i></div>
                <h3>Réservation rapide</h3>
                <p>Choisir une date de visite et confirmer la demande.</p>
            </div>
            <div class="panel-card">
                <div class="panel-icon"><i class="fa-solid fa-robot"></i></div>
                <h3>Chatbot HelpMe</h3>
                <p>Réponses instantanées sur le site et les professionnels.</p>
            </div>
        </div>
    </div>
</section>

<section class="section container" id="services">
    <div class="section-head">
        <div>
            <span class="eyebrow">Services</span>
            <h2>Catégories principales</h2>
        </div>
        <p>Les domaines les plus demandés sur la plateforme.</p>
    </div>
    <div class="grid services-grid" id="servicesGrid"></div>
    <template id="serviceTemplate">
        <article class="service-card reveal">
            <div class="service-icon"></div>
            <h3></h3>
            <p></p>
        </article>
    </template>
</section>

<section class="section container" id="professionals">
    <div class="section-head">
        <div>
            <span class="eyebrow">Annuaire</span>
            <h2>Professionnels disponibles</h2>
        </div>
        <p>Recherchez, filtrez et sélectionnez un prestataire.</p>
    </div>

    <div class="filters reveal">
        <input id="searchInput" class="input" type="text" placeholder="Rechercher un professionnel, un métier, une ville...">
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
            <h2>Demande de visite</h2>
        </div>
        <p>Choisissez le professionnel, puis fixez la date et l'heure.</p>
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
                    <input class="input" type="text" name="clientName" placeholder="Votre nom">
                </div>
                <div>
                    <label>Email</label>
                    <input class="input" type="email" name="clientEmail" placeholder="Votre email">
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
            <p class="hint">La réservation nécessite une connexion client.</p>
        </form>
    </div>
</section>

<section class="chat-widget">
    <button id="chatToggle" class="chat-toggle" type="button"><i class="fa-solid fa-message"></i></button>
    <div id="chatbot" class="chatbot hidden">
        <div class="chat-head">
            <div>
                <strong>HelpMe Assistant</strong>
                <div>Chatbot Mistral</div>
            </div>
            <button id="closeChat" type="button"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <div id="chatMessages" class="chat-messages">
            <div class="chat-msg bot">Bonjour, je peux t’aider à chercher un professionnel, comprendre les tarifs ou réserver une visite.</div>
        </div>
        <form id="chatForm" class="chat-form">
            <input id="chatInput" class="input" type="text" placeholder="Écris ta question...">
            <button class="btn btn-primary" type="submit">Envoyer</button>
        </form>
    </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
