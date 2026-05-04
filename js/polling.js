/* =============================
   js/polling.js — AJAX Polling
   Synchronisation état de partie
   ============================= */

(function () {
  const INTERVAL = 2000;
  let lastTs = Math.floor(Date.now() / 1000) - 5;
  let timer;

  async function poll() {
    try {
      const res = await fetch(`api/state.php?code=${GAME_CODE}&since=${lastTs}&t=${Date.now()}`);
      if (!res.ok) return;
      const data = await res.json();
      if (!data.ok) return;

      lastTs = data.server_ts;

      // Journal
      if (data.log && data.log.length > 0) {
        data.log.forEach(entry => addJournalEntry(entry.player, entry.action, entry.ts));
      }

      // Mise à jour de l'état local
      const prev = { ...gameState };
      gameState.currentRoom    = data.current_room;
      gameState.roomsSolved    = data.rooms_solved;
      gameState.room1Solved    = data.room1.solved;
      gameState.room2Solved    = data.room2.solved;
      gameState.room2Attempts  = data.room2.attempts;
      gameState.room3Solved    = data.room3.solved;
      gameState.room3Selected  = data.room3.selected;
      gameState.room4Solved    = data.room4.solved;
      gameState.room4HostReady = data.room4.host_ready;
      gameState.room4GuestReady= data.room4.guest_ready;
      gameState.status         = data.status;

      updateNav();
      updateProgress();

      // Salle 2 : nb tentatives
      const attEl = document.getElementById('attempts-count');
      if (attEl) attEl.textContent = gameState.room2Attempts;

      // Salle 3 : sélection partagée
      if (JSON.stringify(prev.room3Selected) !== JSON.stringify(gameState.room3Selected)) {
        updateRoom3UI(gameState.room3Selected);
      }

      // Salle 4
      updateRoom4UI(gameState);

      // Transition vers nouvelle salle (déclenchée par l'autre joueur)
      if (data.current_room > prev.currentRoom && data.current_room <= 4) {
        const roomNames = { 2: 'Scriptorium', 3: 'Laboratoire', 4: 'Crypte Finale' };
        showToast(`✦ ${roomNames[data.current_room] || 'Salle ' + data.current_room} déverrouillée !`, 'success');
        setTimeout(() => showRoom(data.current_room), 800);
      }

      // Salle 1 résolue (par l'autre joueur)
      if (!prev.room1Solved && gameState.room1Solved) {
        document.getElementById('room1-solved-msg')?.classList.remove('hidden');
        document.getElementById('room1-actions')?.classList.add('hidden');
      }

      // Fin de partie
      if (data.status === 'finished' && prev.status !== 'finished') {
        clearInterval(timer);
        showToast('✦✦✦ Le Codex est révélé ! Félicitations !', 'success', 6000);
        setTimeout(() => showRoom('victory'), 1500);
      }

    } catch (e) {
      // Silencieux
    }
  }

  function start() { poll(); timer = setInterval(poll, INTERVAL); }
  function stop()  { clearInterval(timer); }

  document.addEventListener('visibilitychange', () => {
    if (document.hidden) stop(); else start();
  });

  document.addEventListener('DOMContentLoaded', start);
})();
