import { FileField } from './FileField';

export interface Shot { src: string; label: string }

/** Liste ordonnée de captures : chacune a son libellé, affiché sous l'image et lu par les lecteurs d'écran. */
export function ImagesField({ id, value, current, onChange }: { id: string; value: Shot[]; current: () => Shot[]; onChange: (v: Shot[]) => void }) {
  const set = (i: number, patch: Partial<Shot>) => onChange(value.map((s, k) => (k === i ? { ...s, ...patch } : s)));
  const up = (i: number) => onChange(value.map((s, k) => (k === i - 1 ? value[i]! : k === i ? value[i - 1]! : s)));
  return (
    <div className="images-field">
      {value.map((s, i) => (
        <div className="row" key={s.src}>
          <img className="thumb" src={s.src} alt="" />
          <input value={s.label} maxLength={80} placeholder="Libellé, ex. « Le tableau de bord »" aria-label={`Libellé de la capture ${i + 1}`} onChange={(e) => set(i, { label: e.target.value })} />
          <button type="button" className="btn btn-sm" disabled={i === 0} aria-label={`Monter la capture ${i + 1}`} onClick={() => up(i)}>Monter</button>
          <button type="button" className="btn btn-sm" aria-label={`Retirer la capture ${i + 1}`} onClick={() => onChange(value.filter((_, k) => k !== i))}>Retirer</button>
        </div>
      ))}
      {value.length < 12 && <FileField key={value.length} id={id} accept="image" value="" 
        // La liste est relue à la fin de l'envoi : un libellé a pu être saisi entre-temps.
        onChange={(src) => src && onChange([...current(), { src, label: '' }])} />}
    </div>
  );
}
