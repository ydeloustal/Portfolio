/* Outils communs aux aperçus de la fenêtre de projet. */

/** Petit écran : la fenêtre devient une feuille à deux onglets, l'aperçu ne démarre qu'à l'ouverture de son onglet. */
export const small = matchMedia('(max-width: 899px)');

export const icon = (n) => `<svg class="i${n === 'gh' ? ' f' : ''}" aria-hidden="true"><use href="#i-${n}"/></svg>`;

export const esc = (s) => String(s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

/** Barre d'outils au-dessus de l'aperçu : une adresse ou un nom, puis des boutons. */
export const tools = (label, extra) => `<div class="pv-tools"><span class="addr">${label}</span>${extra}</div>`;

export const openLink = (href, label) => (href
    ? `<a class="ib" href="${esc(href)}" target="_blank" rel="noopener" aria-label="${label}">${icon(label.startsWith('Code') ? 'gh' : 'ext')}</a>`
    : '');

/** Aide sous l'aperçu ; « next » (commande du récit interactif) est mis en forme de code. */
export const note = (p) => (p.note ? `<p class="pv-note">${esc(p.note).replace(/\bnext\b/, '<code>next</code>')}</p>` : '');

/** Taille utile d'un élément, sans ses marges intérieures. */
export const boxSize = (el) => {
    const cs = getComputedStyle(el);
    return [
        el.clientWidth - parseFloat(cs.paddingLeft) - parseFloat(cs.paddingRight),
        el.clientHeight - parseFloat(cs.paddingTop) - parseFloat(cs.paddingBottom),
    ];
};
