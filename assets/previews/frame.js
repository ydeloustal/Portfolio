import { boxSize, esc, icon, note, openLink, small, tools } from './shared.js';

/** Site web, expérience interactive ou app en ligne : le vrai site dans un cadre, mis à l'échelle. */
export function framePreview(p) {
    const web = p.kind === 'web';
    const SIZES = { desk: [1280, 800], mob: [390, 844] };
    let dev = p.kind === 'mobile' || (web && small.matches) ? 'mob' : 'desk';
    const el = document.createElement('div');
    el.className = 'pv pv-' + p.kind;
    el.innerHTML = tools(`<b>${esc(p.host)}</b>`,
        (web ? '<div class="seg2" role="group" aria-label="Largeur d’écran"><button type="button" data-dev="desk">Ordinateur</button><button type="button" data-dev="mob">Mobile</button></div>' : '')
        + `<button type="button" class="ib" data-act="reload" aria-label="Recharger l’aperçu">${icon('rel')}</button>`
        + (p.kind === 'interactive' ? `<button type="button" class="ib" data-act="full" aria-label="Plein écran">${icon('full')}</button>` : '')
        + openLink(p.open, 'Ouvrir le site dans un nouvel onglet'))
        + `<div class="pv-stage"><div class="dev"><div class="pv-load"><span class="spin" aria-hidden="true"></span><span class="msg">Chargement de ${esc(p.host)}…</span></div></div></div>`
        + note(p);
    const stage = el.querySelector('.pv-stage');
    const box = el.querySelector('.dev');
    const load = el.querySelector('.pv-load');
    const msg = el.querySelector('.msg');
    let ifr = null;
    let ro = null;
    let slow = 0;
    let on = false;
    const size = () => {
        const [vw, vh] = SIZES[dev];
        const [W, H] = boxSize(stage);
        const s = Math.max(0.1, Math.min(W / vw, H / vh, 1));
        box.style.width = vw * s + 'px';
        box.style.height = vh * s + 'px';
        if (ifr) { ifr.style.width = vw + 'px'; ifr.style.height = vh + 'px'; ifr.style.transform = `scale(${s})`; }
    };
    const setDev = (d) => {
        dev = d;
        box.classList.toggle('m', d === 'mob');
        el.querySelectorAll('[data-dev]').forEach((b) => b.setAttribute('aria-pressed', b.dataset.dev === d));
        size();
    };
    const reload = () => {
        load.classList.remove('gone');
        msg.textContent = `Chargement de ${p.host}…`;
        if (ifr) ifr.remove();
        ifr = document.createElement('iframe');
        ifr.title = 'Aperçu en direct : ' + p.title;
        ifr.src = p.frame;
        ifr.setAttribute('sandbox', 'allow-scripts allow-same-origin allow-forms allow-popups allow-popups-to-escape-sandbox');
        ifr.addEventListener('load', () => { clearTimeout(slow); load.classList.add('gone'); });
        box.prepend(ifr);
        size();
        clearTimeout(slow);
        slow = setTimeout(() => {
            msg.innerHTML = `Le site met du temps à répondre. <a href="${esc(p.open)}" target="_blank" rel="noopener">L’ouvrir dans un onglet</a>`;
        }, 12000);
    };
    el.addEventListener('click', (e) => {
        const b = e.target.closest('button');
        if (!b) return;
        if (b.dataset.dev) setDev(b.dataset.dev);
        if (b.dataset.act === 'reload') reload();
        if (b.dataset.act === 'full') (document.fullscreenElement ? document.exitFullscreen() : stage.requestFullscreen?.());
    });
    setDev(dev);
    return {
        el,
        start() { if (on) return; on = true; ro = new ResizeObserver(size); ro.observe(stage); reload(); },
        stop() {
            on = false;
            ro?.disconnect();
            clearTimeout(slow);
            ifr?.remove();
            ifr = null;
            if (document.fullscreenElement) document.exitFullscreen();
        },
    };
}

/** Rien à essayer en ligne : la capture du projet, et ses liens. */
export function coverPreview(p) {
    const el = document.createElement('div');
    el.className = 'pv pv-cover-only';
    el.innerHTML = tools(`<b>${esc(p.title)}</b>`, openLink(p.open, 'Ouvrir le site dans un nouvel onglet') + openLink(p.repo, 'Code source sur GitHub'))
        + `<div class="pv-cover">${p.cover ? `<img src="${esc(p.cover)}" alt="Capture de ${esc(p.title)}" width="1280" height="800">` : ''}</div>`;
    return { el, start() {}, stop() {} };
}
