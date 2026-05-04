/* =============================
   js/room3.js — Alchimie
   ============================= */

const INGREDIENT_ICONS = {
  soufre:    '🔥',
  mercure:   '💧',
  sel:       '🧂',
  belladone: '🌿',
  cendre:    '🪨',
  sang:      '🩸',
};

async function toggleIngredient(id) {
  if (gameState.room3Solved) return;

  const res = await apiFetch('api/action.php', 'POST', {
    code:       GAME_CODE,
    action:     'room3_toggle',
    ingredient: id,
  });

  if (!res.ok) { showToast(res.error, 'error'); return; }
  updateRoom3UI(res.selected);
  gameState.room3Selected = res.selected;
  document.getElementById('btn-room3-submit').disabled = res.selected.length !== 3;
}

function updateRoom3UI(selected) {
  // Highlight ingrédients
  document.querySelectorAll('.ingredient').forEach(el => {
    const id = el.id.replace('ing-', '');
    el.classList.toggle('selected', selected.includes(id));
  });

  // Slots chaudron
  for (let i = 0; i < 3; i++) {
    const slot = document.getElementById('slot-' + i);
    if (!slot) continue;
    if (selected[i]) {
      slot.textContent = INGREDIENT_ICONS[selected[i]] || '?';
      slot.classList.add('filled');
    } else {
      slot.textContent = '';
      slot.classList.remove('filled');
    }
  }

  const countEl = document.getElementById('selected-count');
  if (countEl) countEl.textContent = selected.length;

  const btn = document.getElementById('btn-room3-submit');
  if (btn) btn.disabled = selected.length !== 3;
}

async function submitRoom3() {
  if (gameState.room3Solved) return;
  if (gameState.room3Selected.length !== 3) { showToast('Sélectionnez 3 ingrédients.', 'error'); return; }

  const btn   = document.getElementById('btn-room3-submit');
  const errEl = document.getElementById('room3-error-msg');
  setLoading(btn, true);
  errEl.classList.add('hidden');

  const res = await apiFetch('api/action.php', 'POST', {
    code:   GAME_CODE,
    action: 'room3_submit',
  });
  setLoading(btn, false);

  if (!res.ok) { showToast(res.error, 'error'); return; }

  if (res.correct) {
    document.getElementById('room3-solved-msg').classList.remove('hidden');
    document.getElementById('room3-actions').classList.add('hidden');
    document.querySelectorAll('.ingredient').forEach(el => el.style.pointerEvents = 'none');
    showToast('✦ Tria Prima trouvée !', 'success');
    setTimeout(() => showRoom(4), 1200);
  } else {
    errEl.textContent = res.message;
    errEl.classList.remove('hidden');
    updateRoom3UI([]);
    gameState.room3Selected = [];
    // Shake les slots
    document.querySelectorAll('.ingredient.selected').forEach(el => {
      el.classList.add('wrong');
      setTimeout(() => el.classList.remove('wrong'), 500);
    });
  }
}

async function clearRoom3() {
  if (gameState.room3Solved) return;
  // Toggle off each selected
  const toRemove = [...gameState.room3Selected];
  for (const id of toRemove) {
    await apiFetch('api/action.php', 'POST', { code: GAME_CODE, action: 'room3_toggle', ingredient: id });
  }
  updateRoom3UI([]);
  gameState.room3Selected = [];
}
