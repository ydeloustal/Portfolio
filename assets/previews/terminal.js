import { icon, note, openLink, tools } from './shared.js';

/*
 * Programmes en terminal : calculator.py (Calculatrice) et main.py (Guess the number) rejoués à l'identique,
 * y compris leurs erreurs Python (ValueError, TypeError) et leur sortie, d'après les dépôts GitHub.
 */
class PyErr extends Error { constructor(type, msg, frame) { super(msg); this.type = type; this.frame = frame } }
const pyRepr = s => s.includes("'") && !s.includes('"') ? `"${s}"` : `'${s.replace(/\\/g, '\\\\').replace(/'/g, "\\'")}'`;
const FLOAT_RE = /^[+-]?((\d(_?\d)*)(\.(\d(_?\d)*)?)?|\.\d(_?\d)*)([eE][+-]?\d(_?\d)*)?$/;
const pyFloat = (s, frame) => {
  const t = s.trim();
  if (FLOAT_RE.test(t)) return { t: 'float', v: Number(t.replace(/_/g, '')) };
  const l = t.toLowerCase().replace(/^[+-]/, '');
  if (l === 'inf' || l === 'infinity') return { t: 'float', v: t.startsWith('-') ? -Infinity : Infinity };
  if (l === 'nan') return { t: 'float', v: NaN };
  throw new PyErr('ValueError', `could not convert string to float: ${pyRepr(s)}`, frame);
};
const pyInt = (s, frame) => {
  const t = s.trim();
  if (/^[+-]?\d(_?\d)*$/.test(t)) return parseInt(t.replace(/_/g, ''), 10);
  throw new PyErr('ValueError', `invalid literal for int() with base 10: ${pyRepr(s)}`, frame);
};
const pyStr = x => {
  if (x.t === 'str') return x.v;
  if (x.t === 'int') return String(x.v);
  const v = x.v;
  if (Number.isNaN(v)) return 'nan';
  if (!Number.isFinite(v)) return v > 0 ? 'inf' : '-inf';
  const a = Math.abs(v);
  if (a !== 0 && (a >= 1e16 || a < 1e-4)) return v.toExponential().replace(/e([+-])(\d)$/, 'e$10$2');
  if (Number.isInteger(v)) return (Object.is(v, -0) ? '-0' : String(v)) + '.0';
  return String(v);
};
const pyOp = (a, b, o, frame) => {
  const num = x => x.t !== 'str';
  if (num(a) && num(b)) {
    const v = o === '+' ? a.v + b.v : o === '-' ? a.v - b.v : o === '*' ? a.v * b.v : a.v / b.v;
    return { t: a.t === 'int' && b.t === 'int' && o !== '/' ? 'int' : 'float', v };
  }
  if (o === '+' && a.t === 'str' && b.t === 'str') return { t: 'str', v: a.v + b.v };
  if (o === '+' && a.t === 'str') throw new PyErr('TypeError', `can only concatenate str (not "${b.t}") to str`, frame);
  if (o === '*') throw new PyErr('TypeError', `can't multiply sequence by non-int of type '${a.t === 'str' ? b.t : a.t}'`, frame);
  throw new PyErr('TypeError', `unsupported operand type(s) for ${o}: '${a.t}' and '${b.t}'`, frame);
};

const PROGRAMS = {
  calculatrice: {
    file: 'calculator.py', entry: ['39', 'Calculator().calculate()'], fn: 'calculate',
    async run(io) {
      let res = { t: 'int', v: 0 };
      for (;;) {
        io.print('Welcome to the calculator !!!');
        io.print("To use the precedent result,use 'res' instead of a number");
        const s1 = await io.input('Enter the first number: ', 'decimal', ['12', '8', 'res']);
        const s2 = await io.input('Enter the second number: ', 'decimal', ['4', '0', 'res']);
        const n1 = s1 === 'res' ? res : pyFloat(s1, ['14', 'nbr1 = float(nbr1)']);
        const n2 = s2 === 'res' ? res : pyFloat(s2, ['19', 'nbr2 = float(nbr2)']);
        const op = await io.input('Enter the operator: ', 'text', ['+', '-', '*', '/']);
        if (op === '+') res = pyOp(n1, n2, '+', ['24', 'res = nbr1 + nbr2']);
        else if (op === '-') res = pyOp(n1, n2, '-', ['26', 'res = nbr1 - nbr2']);
        else if (op === '*') res = pyOp(n1, n2, '*', ['28', 'res = nbr1 * nbr2']);
        else if (op === '/') {
          if (n2.t !== 'str' && n2.v === 0) io.print('You cannot divide by zero');
          else res = pyOp(n1, n2, '/', ['33', 'res = nbr1 / nbr2']);
        } else res = { t: 'str', v: 'Invalid operator' };
        io.print('The res is ' + pyStr(res), 'ok');
      }
    },
  },
  'guess-the-number': {
    file: 'main.py', entry: ['22', 'random_numbers()'], fn: 'random_numbers',
    async run(io) {
      const number = 1 + Math.floor(Math.random() * 100);
      let compteur = 1, lo = 1, hi = 100;
      io.print('Welcome !!!');
      io.print('Guess the number between 1 and 100');
      for (;;) {
        const mid = String(Math.floor((lo + hi) / 2));
        const guess = pyInt(await io.input(`Attempt number ${compteur} : `, 'numeric', [mid]), ['10', 'guess = int(input(f"Attempt number {compteur} : "))']);
        if (guess < number) { io.print('The number is too low', 'warn'); lo = Math.max(lo, guess + 1) }
        else { io.print('The number is too high', 'warn'); hi = Math.min(hi, guess - 1) }
        if (guess === number) { io.print(`Guessed in ${compteur} try, see you next time !`, 'ok'); break }
        compteur += 1;
      }
    },
  },
};

export function terminalPreview(p) {
  const prog = PROGRAMS[p.slug];
  const el = document.createElement('div');
  el.className = 'pv pv-terminal';
  el.innerHTML = tools(`<b>python ${prog.file}</b>`,
    `<button type="button" class="ib" data-act="restart" aria-label="Relancer le programme">${icon('rel')}</button>` + openLink(p.repo, 'Code source sur GitHub')) +
    `<div class="pv-stage"><div class="term" role="log" aria-label="Terminal" tabindex="-1"></div><div class="keys" aria-label="Saisies rapides"></div></div>` + note(p);
  const term = el.querySelector('.term'), keys = el.querySelector('.keys');
  let gen = 0, current = null;
  const scroll = () => { term.scrollTop = term.scrollHeight };
  const print = (text, cls) => { const d = document.createElement('div'); d.className = 'ln' + (cls ? ' ' + cls : ''); d.textContent = text; term.append(d); scroll() };
  const chips = (vals, pick) => {
    keys.replaceChildren(...vals.map(v => { const b = document.createElement('button'); b.type = 'button'; b.className = 'pill sm'; b.textContent = v; b.addEventListener('click', () => pick(v)); return b }));
  };
  const input = (prompt, mode, sugg) => {
    const my = gen;
    return new Promise(resolve => {
      const row = document.createElement('label'); row.className = 'ln row';
      row.append(prompt);
      const inp = document.createElement('input');
      Object.assign(inp, { type: 'text', autocomplete: 'off', spellcheck: false, inputMode: mode });
      inp.setAttribute('autocapitalize', 'off'); inp.setAttribute('aria-label', prompt.trim());
      row.append(inp); term.append(row); scroll();
      const hadFocus = el.contains(document.activeElement) && document.activeElement !== el;
      current = inp;
      const submit = () => {
        if (my !== gen) return;
        const v = inp.value, keep = document.activeElement === inp || hadFocus;
        const sp = document.createElement('span'); sp.className = 'in'; sp.textContent = v;
        inp.replaceWith(sp); keys.replaceChildren(); current = null;
        resolve(v);
        if (keep) queueMicrotask(() => current && current.focus({ preventScroll: true }));
      };
      inp.addEventListener('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); submit() } });
      chips(sugg, v => { inp.value = v; submit(); if (current) current.focus({ preventScroll: true }) });
      if (hadFocus) inp.focus({ preventScroll: true });
    });
  };
  const run = async () => {
    const my = ++gen;
    term.replaceChildren(); keys.replaceChildren();
    print('$ python ' + prog.file, 'cmd');
    try {
      await prog.run({ print: (t, c) => { if (my === gen) print(t, c) }, input });
    } catch (err) {
      if (my !== gen) return;
      if (!(err instanceof PyErr)) throw err;
      print('Traceback (most recent call last):', 'err');
      print(`  File "${prog.file}", line ${prog.entry[0]}, in <module>\n    ${prog.entry[1]}`, 'err');
      print(`  File "${prog.file}", line ${err.frame[0]}, in ${prog.fn}\n    ${err.frame[1]}`, 'err');
      print(`${err.type}: ${err.message}`, 'err');
    }
    if (my !== gen) return;
    print('$', 'cmd');
    chips(['Relancer'], run);
  };
  term.addEventListener('click', () => { if (current && !getSelection().toString()) current.focus({ preventScroll: true }) });
  el.querySelector('[data-act="restart"]').addEventListener('click', run);
  let on = false;
  return { el, start() { if (on) return; on = true; run() }, stop() { on = false; gen++ } };
}
