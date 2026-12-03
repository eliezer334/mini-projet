// app.js - interface des taches d'equipe (Dev A : JavaScript)
// Contrat avec l'API (api.php) :
//   GET    api.php          -> [ {id, titre, fait, creeLe} ]
//   POST   api.php          {titre}  -> la tache creee
//   PATCH  api.php?id=...   -> la tache mise a jour (cocher / decocher)
//   DELETE api.php?id=...   -> {success: true, id}

const API_URL = 'api.php';

const taskForm = document.getElementById('task-form');
const taskTitleInput = document.getElementById('task-title');
const statusMessage = document.getElementById('status-message');
const taskCounter = document.getElementById('task-counter');
const taskList = document.getElementById('task-list');
const filterButtons = document.querySelectorAll('.filter-btn');

let taches = [];        // taches recues de l'API
let filtre = 'all';     // 'all' | 'todo' | 'done'
let statusTimer = null;

// ---------- Messages ----------
function showStatus(message, type) {
  statusMessage.textContent = message;
  statusMessage.classList.remove('hidden', 'error', 'success');
  if (type) {
    statusMessage.classList.add(type);
  }
  clearTimeout(statusTimer);
  statusTimer = setTimeout(hideStatus, 3000);
}

function hideStatus() {
  statusMessage.textContent = '';
  statusMessage.classList.add('hidden');
  statusMessage.classList.remove('error', 'success');
}

// ---------- Appel a l'API ----------
async function apiRequest(url, options = {}) {
  const response = await fetch(url, {
    headers: { 'Content-Type': 'application/json' },
    ...options,
  });

  let data;
  try {
    data = await response.json();
  } catch (e) {
    throw new Error('Réponse invalide du serveur.');
  }

  if (!response.ok) {
    throw new Error(data && data.error ? data.error : 'Erreur serveur (' + response.status + ').');
  }
  return data;
}

async function loadTaches() {
  try {
    taches = await apiRequest(API_URL);
    renderTaches();
  } catch (error) {
    showStatus(error.message, 'error');
  }
}

// ---------- Affichage ----------
function renderCounter() {
  const restantes = taches.filter(function (t) { return !t.fait; }).length;
  taskCounter.textContent = taches.length
    ? restantes + ' tâche(s) à faire sur ' + taches.length
    : 'Aucune tâche pour le moment.';
}

function renderTaches() {
  renderCounter();

  const visibles = taches.filter(function (t) {
    if (filtre === 'todo') return !t.fait;
    if (filtre === 'done') return t.fait;
    return true;
  });

  taskList.textContent = '';

  if (visibles.length === 0) {
    const empty = document.createElement('li');
    empty.className = 'task-empty';
    empty.textContent = taches.length
      ? 'Aucune tâche dans ce filtre.'
      : 'Ajoutez votre première tâche ci-dessus.';
    taskList.appendChild(empty);
    return;
  }

  visibles.forEach(function (tache) {
    const li = document.createElement('li');
    li.className = 'task-item' + (tache.fait ? ' done' : '');
    li.dataset.id = tache.id;

    const checkbox = document.createElement('input');
    checkbox.type = 'checkbox';
    checkbox.className = 'task-check';
    checkbox.checked = !!tache.fait;
    checkbox.setAttribute('aria-label', 'Marquer comme faite : ' + tache.titre);

    const text = document.createElement('div');
    text.className = 'task-text';

    const title = document.createElement('span');
    title.className = 'task-title';
    title.textContent = tache.titre; // textContent evite l'injection de code

    const date = document.createElement('span');
    date.className = 'task-date';
    date.textContent = 'Ajoutée le ' + tache.creeLe;

    text.append(title, date);

    const btnDelete = document.createElement('button');
    btnDelete.type = 'button';
    btnDelete.className = 'btn btn-danger btn-small task-delete';
    btnDelete.textContent = 'Supprimer';

    li.append(checkbox, text, btnDelete);
    taskList.appendChild(li);
  });
}

// ---------- Actions ----------
async function addTache(event) {
  event.preventDefault();

  const titre = taskTitleInput.value.trim();
  if (titre === '') {
    showStatus('Le titre est obligatoire.', 'error');
    return;
  }

  try {
    const created = await apiRequest(API_URL, {
      method: 'POST',
      body: JSON.stringify({ titre: titre }),
    });
    taches.push(created);
    taskForm.reset();
    taskTitleInput.focus();
    renderTaches();
    showStatus('Tâche ajoutée.', 'success');
  } catch (error) {
    showStatus(error.message, 'error');
  }
}

async function toggleTache(id) {
  try {
    const updated = await apiRequest(API_URL + '?id=' + encodeURIComponent(id), {
      method: 'PATCH',
    });
    taches = taches.map(function (t) { return t.id === id ? updated : t; });
    renderTaches();
  } catch (error) {
    showStatus(error.message, 'error');
    loadTaches(); // resynchronise la liste avec le serveur
  }
}

async function deleteTache(id) {
  if (!confirm('Supprimer cette tâche ?')) return;

  try {
    await apiRequest(API_URL + '?id=' + encodeURIComponent(id), {
      method: 'DELETE',
    });
    taches = taches.filter(function (t) { return t.id !== id; });
    renderTaches();
    showStatus('Tâche supprimée.', 'success');
  } catch (error) {
    showStatus(error.message, 'error');
    loadTaches();
  }
}

function onListClick(event) {
  const li = event.target.closest('li.task-item');
  if (!li) return;

  if (event.target.classList.contains('task-check')) {
    toggleTache(li.dataset.id);
  } else if (event.target.classList.contains('task-delete')) {
    deleteTache(li.dataset.id);
  }
}

function onFilterClick(event) {
  filtre = event.currentTarget.dataset.filter;
  filterButtons.forEach(function (b) {
    b.classList.toggle('active', b === event.currentTarget);
  });
  renderTaches();
}

// ---------- Evenements ----------
taskForm.addEventListener('submit', addTache);
taskList.addEventListener('click', onListClick);
filterButtons.forEach(function (b) { b.addEventListener('click', onFilterClick); });

// ---------- Demarrage ----------
loadTaches();
