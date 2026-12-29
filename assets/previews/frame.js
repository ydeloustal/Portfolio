import { boxSize, esc, icon, note, openLink, tools } from './shared.js';

/** Site web, expérience interactive ou app en ligne : le vrai site dans un cadre, mis à l'échelle. */
export function framePreview(p) {
    const web = p.kind === 'web';
    const game = p.kind === 'interactive';
    const SIZES = { desk: [1280, 800], mob: [390, 844] };
    let dev = p.kind === 'mobile' ? 'mob' : 'desk';
    const el = document.createElement('div');
    el.className = 'pv pv-' + p.kind;
    el.innerHTML = tools(`<b>${esc(p.host)}</b>`,
        (web ? '<div class="seg2" role="group" aria-label="Largeur d’écran"><button type="button" data-dev="desk">Ordinateur</button><button type="button" data-dev="mob">Mobile</button></div>' : '')
        + `<button type="button" class="ib" data-act="reload" aria-label="Recharger l’aperçu">${icon('rel')}</button>`
        + (game ? `<button type="button" class="ib" data-act="full" aria-label="Plein écran">${icon('full')}</button>` : '')
        + openLink(p.open, 'Ouvrir le site dans un nouvel onglet'))
        + '<div class="pv-stage"><div class="dev"><div class="pv-load"></div></div></div>'
        + note(p);
    const stage = el.querySelector('.pv-stage');
    const box = el.querySelector('.dev');
    const load = el.querySelector('.pv-load');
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
        el.querySelectorAll('[data-dev]').forEach((b) => b.setAttribute('aria-pressed', b.dataset.dev === d ? 'true' : 'false'));
        size();
    };
    const reload = () => {
        load.classList.remove('gone');
        load.innerHTML = `<span class="spin" aria-hidden="true"></span><p>Chargement de ${esc(p.host)}…</p>`;
        ifr?.remove();
        ifr = document.createElement('iframe');
        ifr.title = 'Aperçu en direct : ' + p.title;
        ifr.src = p.frame;
        ifr.setAttribute('sandbox', 'allow-scripts allow-same-origin allow-forms allow-popups allow-popups-to-escape-sandbox');
        ifr.addEventListener('load', () => { clearTimeout(slow); load.classList.add('gone'); if (game) ifr?.focus(); });
        box.prepend(ifr);
        size();
        clearTimeout(slow);
        slow = setTimeout(() => {
            load.innerHTML = `<p>Le site met du temps à répondre. <a href="${esc(p.open)}" target="_blank" rel="noopener">L’ouvrir dans un onglet</a></p>`;
        }, 12000);
    };
    // Une expérience interactive capte le clavier (Tab compris) : elle ne démarre que si on le demande.
    const invite = () => {
        load.classList.remove('gone');
        load.innerHTML = `<p>${esc(p.title)} se joue au clavier et garde la touche Tab pour lui. Pour en sortir : un clic en dehors du cadre, ou F6.</p><button type="button" class="pill ink" data-act="reload">${icon('play')}Jouer</button>`;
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
        start() {
            if (on) return;
            on = true;
            ro = new ResizeObserver(size);
            ro.observe(stage);
            if (game) invite(); else reload();
        },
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

const tall = (s) => s.height > s.width;

function picture(p, s, sizes) {
    const img = new Image(s.width, s.height);
    img.alt = `${p.title} : ${s.label}`;
    if (s.srcset) { img.sizes = sizes; img.srcset = s.srcset; }
    img.src = s.src;
    return img;
}

/**
 * Petit écran : les captures se font glisser du doigt. On montre les écrans de téléphone s'il y en a ;
 * une capture d'ordinateur n'y serait qu'une réduction illisible.
 */
export function swipePreview(p) {
    const el = document.createElement('div');
    const phones = p.shots.filter(tall);
    const shots = phones.length ? phones : p.shots;
    if (shots.length) {
        el.className = 'swipe' + (phones.length ? ' tall' : '') + (shots.length === 1 ? ' one' : '');
        el.tabIndex = 0;
        el.setAttribute('role', 'group');
        el.setAttribute('aria-label', 'Captures');
        shots.forEach((s) => {
            const figure = document.createElement('figure');
            const caption = document.createElement('figcaption');
            caption.textContent = s.label;
            figure.append(picture(p, s, phones.length ? '64vw' : '88vw'), caption);
            el.append(figure);
        });
    }
    return { el, start() {}, stop() {} };
}

/** Rien à essayer ici : les captures du projet, une à la fois, chacune avec son nom. */
export function shotsPreview(p) {
    const el = document.createElement('div');
    el.className = 'pv pv-shots';
    el.innerHTML = '<div class="pv-stage"><figure></figure></div>';
    const figure = el.querySelector('figure');
    if (!p.shots.length) {
        figure.innerHTML = `<p class="pv-none">${esc(p.pitch)}</p>`;
        return { el, start() {}, stop() {} };
    }
    const show = (i) => {
        const s = p.shots[i];
        const img = picture(p, s, tall(s) ? '400px' : '860px');
        figure.className = tall(s) ? 'tall' : '';
        figure.replaceChildren(img);
        el.querySelectorAll('.pv-pick button').forEach((b, k) => b.setAttribute('aria-pressed', k === i ? 'true' : 'false'));
    };
    if (p.shots.length > 1) {
        const pick = document.createElement('div');
        pick.className = 'pv-pick';
        pick.setAttribute('role', 'group');
        pick.setAttribute('aria-label', 'Captures');
        pick.innerHTML = p.shots.map((s, i) => `<button type="button" data-shot="${i}">${esc(s.label)}</button>`).join('');
        pick.addEventListener('click', (e) => { const b = e.target.closest('button'); if (b) show(Number(b.dataset.shot)); });
        el.append(pick);
    }
    return { el, start() { if (!figure.firstChild) show(0); }, stop() {} };
}
