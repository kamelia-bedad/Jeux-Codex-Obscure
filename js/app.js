/* =============================
   js/app.js — Utilitaires globaux
   ============================= */

async function apiFetch(url, method = 'GET', data = null) {
  const opts = { method };
  if (data) {
    const fd = new FormData();
    Object.entries(data).forEach(([k, v]) => fd.append(k, v));
    opts.body = fd;
  }
  const res = await fetch(url, opts);
  return res.json();
}

function showToast(msg, type = 'info', duration = 4000) {
  const c = document.getElementById('toast-container');
  if (!c) return;
  const t = document.createElement('div');
  t.className = 'toast' + (type !== 'info' ? ' ' + type : '');
  t.innerHTML = msg;
  c.appendChild(t);
  setTimeout(() => { t.style.transition = 'opacity .4s'; t.style.opacity = '0'; setTimeout(() => t.remove(), 400); }, duration);
}

function setLoading(btn, loading) {
  if (!btn) return;
  btn.disabled = loading;
  if (loading) { btn._orig = btn.innerHTML; btn.innerHTML = '<span class="spinner"></span> …'; }
  else { btn.innerHTML = btn._orig || btn.innerHTML; }
}

/* Navigation entre salles */
function showRoom(num) {
  document.querySelectorAll('.room-section').forEach(s => s.classList.add('hidden'));
  const target = num === 'victory'
    ? document.getElementById('room-victory')
    : document.getElementById('room-' + num);
  if (target) target.classList.remove('hidden');

  // Hints
  document.querySelectorAll('[id^="hint-room-"]').forEach(h => h.classList.add('hidden'));
  if (num !== 'victory') {
    const hint = document.getElementById('hint-room-' + num);
    if (hint) hint.classList.remove('hidden');
  }
}

function updateNav() {
  if (!window.gameState) return;
  const { roomsSolved, currentRoom, status } = gameState;

  for (let i = 1; i <= 4; i++) {
    const el = document.getElementById('nav-room-' + i);
    if (!el) continue;
    el.className = 'room-item';
    if (roomsSolved.includes(i))    el.classList.add('solved');
    else if (i <= currentRoom)      el.classList.add('active');
    else                            el.classList.add('locked');
  }
}

function updateProgress() {
  if (!window.gameState) return;
  const pct = (gameState.roomsSolved.length / 4) * 100;
  const bar = document.getElementById('progress-bar');
  if (bar) bar.style.width = pct + '%';
}

function addJournalEntry(player, action, ts) {
  const container = document.getElementById('journal-entries');
  if (!container) return;
  const el = document.createElement('div');
  el.className = 'journal-entry';
  const d = new Date(ts * 1000);
  const time = d.getHours().toString().padStart(2,'0') + ':' + d.getMinutes().toString().padStart(2,'0');
  el.innerHTML = `<span class="je-time">${time}</span><span class="je-player">${player}</span> ${action}`;
  container.insertBefore(el, container.firstChild);
  // Garder 20 entrées max
  while (container.children.length > 20) container.removeChild(container.lastChild);
}
