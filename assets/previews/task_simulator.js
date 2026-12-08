import { boxSize, esc, icon, openLink, small, tools } from './shared.js';

/**
 * Application mobile Task Simulator, reproduite d'après son code (app/(tabs)/index.tsx et backend/server.js) :
 * le serveur est simulé dans la page, l'app l'interroge toutes les 5 s et le journal montre les échanges.
 */
export function taskSimulatorPreview(p) {
  const el = document.createElement('div');
  el.className = 'pv pv-mobile';
  el.innerHTML = tools(`<b>Task Simulator</b><span class="dim">serveur simulé dans la page</span>`,
    `<button type="button" class="ib" data-act="reset" aria-label="Réinitialiser l’application">${icon('rel')}</button>` + openLink(p.repo, 'Code source sur GitHub')) +
    `<div class="pv-stage">
      <div class="phone"><div class="scr"><div class="ts">
        <div class="ts-list" role="list" aria-label="Tâches" aria-live="polite"></div>
        <div class="ts-foot"><button type="button" class="ts-btn">Simuler des ajouts</button>
          <div class="ts-legend"><span style="color:#BFC6C4">Todo</span><span style="color:#4db5ff">In Progress</span><span style="color:#96f75a">Done</span></div></div>
      </div></div></div>
      <aside class="netlog" aria-label="Échanges avec l’API">
        <h3>Réseau</h3>
        <p>L’app interroge l’API toutes les 5${' '}s et ne télécharge que les tâches créées depuis la dernière synchro. « Simuler des ajouts » fait créer au serveur une tâche toutes les 5${' '}s, dix au total.</p>
        <ol></ol>
      </aside>
    </div>`;
  const stage = el.querySelector('.pv-stage'), phone = el.querySelector('.phone'), scr = el.querySelector('.scr'), app = el.querySelector('.ts');
  const list = el.querySelector('.ts-list'), ol = el.querySelector('ol'), log = el.querySelector('.netlog');
  let db, tasks, lastDate, loading, fetching, simTimer, simCount, syncTimer, ro, on = false, seq = 0;

  const stamp = () => new Date().toLocaleTimeString('fr-FR');
  const note = (src, text, res, cls) => {
    const li = document.createElement('li'); li.className = cls || '';
    li.innerHTML = `<span class="lt">${stamp()}</span><span class="ls">${src}</span><span class="lm">${esc(text)}</span>${res ? `<span class="lr">${esc(res)}</span>` : ''}`;
    ol.prepend(li); while (ol.children.length > 40) ol.lastChild.remove();
  };
  // --- serveur (backend/server.js) ---
  const serverGet = after => db.filter(t => !after || t.createdAt > after).sort((a, b) => a.createdAt < b.createdAt ? -1 : 1).slice(0, 20);
  const serverSimulate = () => {
    if (simTimer) return [409, 'Simulation déjà en cours'];
    simCount = 0;
    simTimer = setInterval(() => {
      if (simCount >= 10) { clearInterval(simTimer); simTimer = null; note('serveur', 'Simulation terminée', '', 'srv'); return }
      db.push({ _id: 't' + (++seq), title: `Tâche simulée #${simCount + 1}`, status: ['todo', 'in_progress', 'done'][Math.floor(Math.random() * 3)], createdAt: new Date().toISOString() });
      note('serveur', `Tâche ${simCount + 1} créée`, '', 'srv');
      simCount++;
    }, 5000);
    return [202, 'Start Simulation'];
  };
  // --- application (loadTasks, toutes les 5 s) ---
  const draw = fresh => {
    if (loading && tasks.length === 0) { list.innerHTML = '<div class="ts-spin" role="status" aria-label="Chargement"></div>'; return }
    const sorted = [...tasks].sort((a, b) => new Date(b.createdAt) - new Date(a.createdAt));
    list.innerHTML = sorted.map(t => `<div role="listitem" class="ts-card ${t.status}${fresh.has(t._id) ? ' new' : ''}"><b>${esc(t.title)}</b><small>${t.status.replace('_', ' ')}</small></div>`).join('');
  };
  const loadTasks = async () => {
    if (fetching) return;
    fetching = true;
    const url = lastDate ? `/tasks?after=${lastDate}` : '/tasks';
    await new Promise(r => setTimeout(r, 120 + Math.random() * 180));
    if (!on) return;
    const fresh = serverGet(lastDate);
    note('app', 'GET ' + url, fresh.length ? `200 · ${fresh.length} nouvelle${fresh.length > 1 ? 's' : ''}` : '200 · rien de nouveau', fresh.length ? 'hit' : '');
    const added = new Set();
    if (fresh.length) {
      lastDate = fresh.reduce((l, t) => new Date(t.createdAt) > new Date(l) ? t.createdAt : l, fresh[0].createdAt);
      const ids = new Set(tasks.map(t => t._id));
      const uniq = fresh.filter(t => !ids.has(t._id));
      uniq.forEach(t => added.add(t._id));
      if (uniq.length) tasks = [...uniq, ...tasks];
    }
    fetching = false; loading = false;
    draw(added);
  };
  el.querySelector('.ts-btn').addEventListener('click', () => {
    const [code, msg] = serverSimulate();
    note('app', 'POST /simulate', `${code} · ${msg}`, code === 409 ? 'warn' : 'hit');
  });
  el.querySelector('[data-act="reset"]').addEventListener('click', () => { stop(); start() });
  const size = () => {
    const [W, H] = boxSize(stage);
    const stacked = small.matches;
    const avH = stacked ? H - 132 : H, avW = stacked ? W : Math.min(W - 300, W * .6);
    const sh = Math.max(240, Math.min(avH - 20, (avW - 20) * 844 / 390, 720));
    const s = sh / 844;
    scr.style.width = 390 * s + 'px'; scr.style.height = sh + 'px';
    app.style.transform = `scale(${s})`;
    phone.style.setProperty('--s', s);
    log.style.maxHeight = stacked ? '120px' : sh + 20 + 'px';
  };
  function start() {
    if (on) return; on = true;
    db = []; tasks = []; lastDate = null; loading = true; fetching = false; simTimer = null; simCount = 0;
    ol.innerHTML = ''; draw(new Set());
    ro = new ResizeObserver(size); ro.observe(stage);
    loadTasks(); syncTimer = setInterval(loadTasks, 5000);
  }
  function stop() { on = false; clearInterval(syncTimer); clearInterval(simTimer); simTimer = null; if (ro) ro.disconnect() }
  return { el, start, stop };
}
