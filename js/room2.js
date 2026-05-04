/* =============================
   js/room2.js — Code César
   ============================= */

function caesarDecode(text, shift) {
  return text.split('').map(c => {
    if (c >= 'A' && c <= 'Z') {
      return String.fromCharCode((c.charCodeAt(0) - 65 + (26 - shift)) % 26 + 65);
    }
    return c;
  }).join('');
}

function updateDecoder(shift) {
  const cipher = document.getElementById('cipher-text')?.textContent || '';
  document.getElementById('shift-display').textContent = shift;
  const decoded = caesarDecode(cipher, parseInt(shift));
  const preview = document.getElementById('decoded-preview');
  if (preview) {
    preview.textContent = decoded;
    // Coloration si ça ressemble à des mots latins
    preview.style.color = decoded.includes(' ') ? 'var(--or-clair)' : 'rgba(242,232,213,0.5)';
  }
}

async function submitRoom2() {
  if (gameState.room2Solved) return;

  const shift = parseInt(document.getElementById('caesar-shift')?.value || 1);
  const btn   = document.querySelector('[onclick="submitRoom2()"]');
  const errEl = document.getElementById('room2-error-msg');

  setLoading(btn, true);
  errEl.classList.add('hidden');

  const res = await apiFetch('api/action.php', 'POST', {
    code:   GAME_CODE,
    action: 'room2_submit',
    shift:  shift,
  });
  setLoading(btn, false);

  if (!res.ok) { showToast(res.error, 'error'); return; }

  if (res.correct) {
    document.getElementById('room2-solved-msg').classList.remove('hidden');
    document.getElementById('room2-actions').classList.add('hidden');
    document.getElementById('caesar-shift').disabled = true;
    showToast('✦ Scriptorium percé !', 'success');
    setTimeout(() => showRoom(3), 1200);
  } else {
    errEl.textContent = res.message + (res.decoded ? ` (décodé : "${res.decoded}")` : '');
    errEl.classList.remove('hidden');
  }
}

// Init decoder on load
document.addEventListener('DOMContentLoaded', () => {
  updateDecoder(1);
});
