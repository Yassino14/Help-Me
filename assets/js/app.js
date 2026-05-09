let chatHistory = [];
const services = [
  { icon: 'fa-car', title: 'Mécanique', desc: 'Entretien, réparation et dépannage.' },
  { icon: 'fa-faucet-drip', title: 'Plomberie', desc: 'Fuites, installations et dépannage sanitaire.' },
  { icon: 'fa-house-chimney', title: 'Maçonnerie', desc: 'Rénovation, construction et petits travaux.' },
  { icon: 'fa-screwdriver-wrench', title: 'Menuiserie', desc: 'Portes, fenêtres et meubles sur mesure.' },
  { icon: 'fa-bolt', title: 'Électricité', desc: 'Installation et maintenance électriques.' },
  { icon: 'fa-paint-roller', title: 'Peinture', desc: 'Finition intérieure et extérieure.' },
  { icon: 'fa-snowflake', title: 'Climatisation', desc: 'Installation, entretien et recharge.' },
  { icon: 'fa-seedling', title: 'Jardinage', desc: 'Entretien et aménagement des espaces verts.' },
];

const els = {
  servicesGrid: document.getElementById('servicesGrid'),
  professionalsGrid: document.getElementById('professionalsGrid'),
  searchInput: document.getElementById('searchInput'),
  categoryFilter: document.getElementById('categoryFilter'),
  availabilityFilter: document.getElementById('availabilityFilter'),
  priceFilter: document.getElementById('priceFilter'),
  priceValue: document.getElementById('priceValue'),
  resultsCount: document.getElementById('resultsCount'),
  reservationForm: document.getElementById('reservationForm'),
  reservationMessage: document.getElementById('reservationMessage'),
  professionalIdInput: document.getElementById('professionalIdInput'),
  professionalNameInput: document.getElementById('professionalNameInput'),
  selectedProTitle: document.getElementById('selectedProTitle'),
  selectedProInfo: document.getElementById('selectedProInfo'),
  selectedProDetails: document.getElementById('selectedProDetails'),
  chatToggle: document.getElementById('chatToggle'),
  chatbot: document.getElementById('chatbot'),
  closeChat: document.getElementById('closeChat'),
  chatForm: document.getElementById('chatForm'),
  chatInput: document.getElementById('chatInput'),
  chatMessages: document.getElementById('chatMessages'),
};

let professionals = [];
let selectedProfessional = null;
let revealObserver = null;

function renderServices() {
  const template = document.getElementById('serviceTemplate');
  if (!template || !els.servicesGrid) return;

  els.servicesGrid.innerHTML = '';
  services.forEach(service => {
    const node = template.content.cloneNode(true);
    node.querySelector('.service-icon').innerHTML = `<i class="fa-solid ${service.icon}"></i>`;
    node.querySelector('h3').textContent = service.title;
    node.querySelector('p').textContent = service.desc;
    els.servicesGrid.appendChild(node);
  });
}

function professionalCard(pro) {
  const template = document.getElementById('professionalTemplate');
  const fragment = template.content.cloneNode(true);
  const card = fragment.firstElementChild;

  card.querySelector('h3').textContent = pro.name || '';
  card.querySelector('.profession').textContent = pro.profession || '';
  card.querySelector('.rating span').textContent = Number(pro.rating || 0).toFixed(1);
  card.querySelector('.description').textContent = pro.description || '';

  const meta = card.querySelector('.meta-row');
  meta.innerHTML = `
    <span class="meta-pill"><i class="fa-solid fa-location-dot"></i> ${pro.location || ''}</span>
    <span class="meta-pill"><i class="fa-solid fa-sack-dollar"></i> ${Number(pro.price || 0).toFixed(2)} TND</span>
    <span class="meta-pill"><i class="fa-solid fa-briefcase"></i> ${pro.experience || 'Expertise'}</span>
  `;

  const availability = card.querySelector('.availability');
  availability.innerHTML = '';
  (pro.availability || []).forEach(day => {
    const span = document.createElement('span');
    span.textContent = day;
    availability.appendChild(span);
  });

  const selectBtn = card.querySelector('.select-btn');
  selectBtn.addEventListener('click', () => selectProfessional(pro));

  const callBtn = card.querySelector('.call-btn');
  callBtn.href = `tel:${String(pro.phone || '').replace(/\s/g, '')}`;
  callBtn.textContent = pro.phone || 'Appeler';

  return card;
}

function revealNode(node) {
  if (!node) return;

  if (revealObserver) {
    revealObserver.observe(node);
  } else {
    node.classList.add('visible');
  }
}

function renderProfessionals(list) {
  if (!els.professionalsGrid) return;

  els.professionalsGrid.innerHTML = '';

  if (els.resultsCount) {
    els.resultsCount.textContent = `${list.length} professionnel(s) trouvé(s)`;
  }

  if (!list.length) {
    els.professionalsGrid.innerHTML = '<div class="notice">Aucun résultat pour ces critères.</div>';
    return;
  }

  list.forEach(pro => {
    const card = professionalCard(pro);
    els.professionalsGrid.appendChild(card);
    revealNode(card);
  });
}

function buildQuery() {
  const params = new URLSearchParams();
  if (els.searchInput?.value.trim()) params.set('search', els.searchInput.value.trim());
  if (els.categoryFilter?.value) params.set('category', els.categoryFilter.value);
  if (els.availabilityFilter?.value) params.set('availability', els.availabilityFilter.value);
  if (els.priceFilter?.value) params.set('maxPrice', els.priceFilter.value);
  return params.toString();
}

async function loadProfessionals() {
  if (!els.professionalsGrid) return;

  try {
    const query = buildQuery();
    const url = query ? `api/professionals.php?${query}` : 'api/professionals.php';

    const res = await fetch(url, {
      headers: { 'Accept': 'application/json' }
    });

    const raw = await res.text();
    let data;

    try {
      data = JSON.parse(raw);
    } catch {
      throw new Error('Réponse JSON invalide');
    }

    if (!res.ok || !data.success) {
      throw new Error(data.error || 'Erreur de chargement');
    }

    professionals = Array.isArray(data.items) ? data.items : [];
    renderProfessionals(professionals);

    if (!selectedProfessional && professionals[0]) {
      selectProfessional(professionals[0], false);
    } else if (selectedProfessional) {
      const stillVisible = professionals.find(p => Number(p.id) === Number(selectedProfessional.id));
      if (!stillVisible && professionals[0]) {
        selectProfessional(professionals[0], false);
      }
    }
  } catch (err) {
    console.error('loadProfessionals error:', err);
    els.professionalsGrid.innerHTML = '<div class="notice error">Impossible de charger les professionnels.</div>';
  }
}

function selectProfessional(pro, scroll = true) {
  selectedProfessional = pro;

  if (els.professionalIdInput) els.professionalIdInput.value = pro.id;
  if (els.professionalNameInput) els.professionalNameInput.value = pro.name;
  if (els.selectedProTitle) els.selectedProTitle.textContent = `${pro.name} — ${pro.profession}`;
  if (els.selectedProInfo) els.selectedProInfo.textContent = pro.description || '';

  if (els.selectedProDetails) {
    els.selectedProDetails.innerHTML = `
      <span class="meta-pill"><i class="fa-solid fa-location-dot"></i> ${pro.location || ''}</span>
      <span class="meta-pill"><i class="fa-solid fa-tags"></i> Tarif : ${Number(pro.price || 0).toFixed(2)} TND</span>
      <span class="meta-pill"><i class="fa-solid fa-star"></i> Note : ${Number(pro.rating || 0).toFixed(1)}/5</span>
      <span class="meta-pill"><i class="fa-solid fa-calendar-days"></i> ${(pro.availability || []).join(', ')}</span>
      <span class="meta-pill"><i class="fa-solid fa-phone"></i> ${pro.phone || ''}</span>
    `;
  }

  if (scroll && document.getElementById('reservation')) {
    document.getElementById('reservation').scrollIntoView({ behavior: 'smooth' });
  }
}

async function submitReservation(e) {
  e.preventDefault();
  if (!els.reservationForm) return;

  const formData = new FormData(els.reservationForm);
  const payload = Object.fromEntries(formData.entries());
  payload.professionalId = Number(payload.professionalId);

  if (els.reservationMessage) els.reservationMessage.textContent = 'Enregistrement en cours...';

  try {
    const res = await fetch('api/reserve.php', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json'
      },
      body: JSON.stringify(payload)
    });

    const raw = await res.text();
    let data;

    try {
      data = JSON.parse(raw);
    } catch {
      throw new Error('Réponse invalide du serveur.');
    }

    if (!res.ok || !data.success) {
      if (els.reservationMessage) els.reservationMessage.textContent = data.error || 'Erreur de réservation.';
      return;
    }

    if (els.reservationMessage) els.reservationMessage.textContent = data.message || 'Réservation enregistrée.';
    els.reservationForm.reset();

    if (selectedProfessional) {
      if (els.professionalIdInput) els.professionalIdInput.value = selectedProfessional.id;
      if (els.professionalNameInput) els.professionalNameInput.value = selectedProfessional.name;
    }
  } catch (err) {
    console.error('Réservation error:', err);
    if (els.reservationMessage) els.reservationMessage.textContent = 'Erreur de connexion. Veuillez réessayer.';
  }
}

function appendChat(text, who = 'bot') {
  if (!els.chatMessages) return;

  const div = document.createElement('div');
  div.className = `chat-msg ${who}`;
  div.textContent = text;
  els.chatMessages.appendChild(div);
  els.chatMessages.scrollTop = els.chatMessages.scrollHeight;
}

async function submitChat(e) {
  e.preventDefault();

  const text = els.chatInput.value.trim();
  if (!text) return;

  appendChat(text, 'user');
  chatHistory.push({ role: 'user', content: text });
  els.chatInput.value = '';

  appendChat('Écriture de la réponse...', 'bot');
  const placeholder = els.chatMessages.lastElementChild;

  try {
    const res = await fetch('api/chatbot.php', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json'
      },
      body: JSON.stringify({
        message: text,
        context: {
          professional: selectedProfessional,
          currentProfessionals: professionals.slice(0, 8),
          filters: {
            search: els.searchInput?.value || '',
            category: els.categoryFilter?.value || '',
            availability: els.availabilityFilter?.value || '',
            maxPrice: els.priceFilter?.value || ''
          },
          page: window.location.pathname
        },
        history: chatHistory.slice(-8)
      })
    });

    const raw = await res.text();
    let data;

    try {
      data = JSON.parse(raw);
    } catch {
      console.error('Invalid JSON from chatbot.php:', raw);
      throw new Error('Réponse serveur invalide.');
    }

    if (placeholder) placeholder.remove();

    if (!res.ok || !data.success) {
      appendChat(data.error || 'Erreur serveur.', 'bot');
      return;
    }

    const reply = data.reply || 'Réponse indisponible.';
    appendChat(reply, 'bot');
    chatHistory.push({ role: 'assistant', content: reply });
  } catch (err) {
    console.error('Erreur chatbot:', err);
    if (placeholder) placeholder.remove();
    appendChat('Erreur de connexion. Veuillez réessayer.', 'bot');
  }
}
function initReveal() {
  revealObserver = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        entry.target.classList.add('visible');
        revealObserver.unobserve(entry.target);
      }
    });
  }, { threshold: 0.12 });

  document.querySelectorAll('.reveal').forEach(el => revealObserver.observe(el));
}

function initChat() {
  if (!els.chatToggle || !els.chatbot) return;

  els.chatToggle.addEventListener('click', () => els.chatbot.classList.toggle('hidden'));
  els.closeChat?.addEventListener('click', () => els.chatbot.classList.add('hidden'));
  els.chatForm?.addEventListener('submit', submitChat);
}

function bindFilters() {
  [els.searchInput, els.categoryFilter, els.availabilityFilter].forEach(el => {
    if (el) {
      el.addEventListener('input', loadProfessionals);
      el.addEventListener('change', loadProfessionals);
    }
  });

  if (els.priceFilter && els.priceValue) {
    els.priceValue.textContent = els.priceFilter.value;
    els.priceFilter.addEventListener('input', () => {
      els.priceValue.textContent = els.priceFilter.value;
      loadProfessionals();
    });
  }
}

document.addEventListener('DOMContentLoaded', () => {
  renderServices();
  initReveal();
  initChat();
  bindFilters();
  els.reservationForm?.addEventListener('submit', submitReservation);
  loadProfessionals();
});