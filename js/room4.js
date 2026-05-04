/* =============================
   js/room4.js — Activation simultanée
   ============================= */

let myPressed = false;
let cancelTimer = null;

async function pressSync() {
  if (gameState.room4Solved) return;

  const btn = document.getElementById('sync-btn');
  const statusText = document.getElementById('sync-status-text');

  if (myPressed) {
    // Annuler
    myPressed = false;
    btn.classList.remove('pressed');
    if (cancelTimer) clearTimeout(cancelTimer);
    statusText.textContent = 'Appuyez quand votre compagnon est prêt…';
    await apiFetch('api/action.php', 'POST', { code: GAME_CODE, action: 'room4_cancel' });
    return;
  }

  // Presser
  myPressed = true;
  btn.classList.add('pressed');
  statusText.textContent = 'Main posée… Attendez votre compagnon.';
  showToast('✋ Vous avez posé la main. Attendez votre compagnon !');

  const res = await apiFetch('api/action.php', 'POST', { code: GAME_CODE, action: 'room4_ready' });

  if (res.synced) {
    handleVictory();
    return;
  }

  // Auto-cancel après 5 secondes si pas de synchro
  cancelTimer = setTimeout(async () => {
    if (!gameState.room4Solved) {
      myPressed = false;
      btn.classList.remove('pressed');
      statusText.textContent = 'Trop tard… Recommencez ensemble.';
      showToast('⌛ Synchronisation ratée. Réessayez.', 'error');
      await apiFetch('api/action.php', 'POST', { code: GAME_CODE, action: 'room4_cancel' });
    }
  }, 6000);
}

function updateRoom4UI(state) {
  const youIndicator     = document.getElementById('sync-you');
  const partnerIndicator = document.getElementById('sync-partner');

  if (!youIndicator || !partnerIndicator) return;

  const myReady      = MY_ROLE === 'host' ? state.room4HostReady  : state.room4GuestReady;
  const partnerReady = MY_ROLE === 'host' ? state.room4GuestReady : state.room4HostReady;

  youIndicator.classList.toggle('ready', myReady);
  partnerIndicator.classList.toggle('ready', partnerReady);

  if (state.room4Solved) {
    handleVictory();
    return;
  }

  const statusText = document.getElementById('sync-status-text');
  if (partnerReady && !myReady && statusText) {
    statusText.textContent = '⚡ Votre compagnon attend — appuyez maintenant !';
    statusText.style.color = 'var(--or-clair)';
    showToast('⚡ ' + PARTNER + ' a posé la main — appuyez !', 'info', 3000);
  }
}

function handleVictory() {
  if (gameState.room4Solved || document.getElementById('room-victory')?.classList.contains('hidden') === false) {
    const btn = document.getElementById('sync-btn');
    if (btn) { btn.classList.add('pressed'); btn.style.cursor = 'default'; }
  }
}
