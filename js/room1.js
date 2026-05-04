/* =============================
   js/room1.js — Drag & Drop Timeline
   ============================= */

let dragSrc = null;

function dragStart(e) {
  dragSrc = e.currentTarget;
  e.currentTarget.classList.add('dragging');
  e.dataTransfer.effectAllowed = 'move';
}

function dragOver(e) {
  e.preventDefault();
  e.dataTransfer.dropEffect = 'move';
  if (e.currentTarget !== dragSrc) {
    e.currentTarget.classList.add('drag-over');
  }
}

function dragLeave(e) {
  e.currentTarget.classList.remove('drag-over');
}

function drop(e) {
  e.preventDefault();
  const target = e.currentTarget;
  target.classList.remove('drag-over');
  if (!dragSrc || dragSrc === target) return;

  // Swap positions in DOM
  const list = document.getElementById('timeline-list');
  const items = [...list.children];
  const srcIdx = items.indexOf(dragSrc);
  const tgtIdx = items.indexOf(target);

  if (srcIdx < tgtIdx) {
    list.insertBefore(dragSrc, target.nextSibling);
  } else {
    list.insertBefore(dragSrc, target);
  }

  // Update numbers
  [...list.children].forEach((item, i) => {
    const num = item.querySelector('.timeline-num');
    if (num) num.textContent = i + 1;
  });
}

document.addEventListener('dragend', () => {
  document.querySelectorAll('.timeline-item').forEach(el => {
    el.classList.remove('dragging', 'drag-over');
  });
  dragSrc = null;
});

async function submitRoom1() {
  if (gameState.room1Solved) return;

  const list = document.getElementById('timeline-list');
  const order = [...list.children].map(el => parseInt(el.dataset.id));
  const btn = document.querySelector('[onclick="submitRoom1()"]');

  setLoading(btn, true);
  const errEl = document.getElementById('room1-error-msg');
  errEl.classList.add('hidden');

  const res = await apiFetch('api/action.php', 'POST', {
    code: GAME_CODE,
    action: 'room1_submit',
    order: order.join(','),
  });
  setLoading(btn, false);

  if (!res.ok) { showToast(res.error, 'error'); return; }

  if (res.correct) {
    document.getElementById('room1-solved-msg').classList.remove('hidden');
    document.getElementById('room1-actions').classList.add('hidden');
    showToast('✦ Bibliothèque résolue !', 'success');
    setTimeout(() => showRoom(2), 1200);
  } else {
    errEl.textContent = res.message;
    errEl.classList.remove('hidden');
    // Shake les items incorrects
    list.querySelectorAll('.timeline-item').forEach(el => {
      el.style.animation = 'none';
      setTimeout(() => { el.style.animation = 'shake 0.3s ease'; }, 10);
    });
  }
}
