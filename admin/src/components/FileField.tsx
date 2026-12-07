import { useState } from 'react';
import { api, ApiError } from '../lib/api';

/** Envoi d'image ou de PDF : le serveur contrôle type et taille, et renvoie le chemin public. */
export function FileField({ id, value, onChange, accept }: { id: string; value: string; onChange: (v: string) => void; accept: 'image' | 'pdf' }) {
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState('');
  const upload = async (file: File) => {
    setBusy(true);
    setError('');
    const form = new FormData();
    form.append('file', file);
    form.append('kind', accept);
    try {
      onChange((await api<{ path: string }>('/upload', { form })).path);
    } catch (e) {
      setError(e instanceof ApiError ? Object.values(e.errors)[0] ?? e.message : 'Envoi impossible.');
    } finally {
      setBusy(false);
    }
  };
  return (
    <div className="row">
      {value && accept === 'image' && <img className="thumb" src={value} alt="" />}
      {value && accept === 'pdf' && <a href={value} target="_blank" rel="noreferrer">Voir le fichier</a>}
      <input id={id} type="file" accept={accept === 'image' ? 'image/png,image/jpeg,image/webp,image/gif' : 'application/pdf'} disabled={busy}
        onChange={(e) => e.target.files?.[0] && upload(e.target.files[0])} style={{ maxWidth: 280 }} />
      {value && <button type="button" className="btn btn-sm" onClick={() => onChange('')}>Retirer</button>}
      {busy && <span className="muted">Envoi…</span>}
      {error && <span className="error" role="alert">{error}</span>}
    </div>
  );
}
