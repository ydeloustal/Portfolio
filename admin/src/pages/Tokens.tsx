import { useMutation, useQueryClient } from '@tanstack/react-query';
import { useState } from 'react';
import { useToast } from '../components/Toast';
import { api, ApiError, fmtDateTime } from '../lib/api';
import { useList } from '../lib/hooks';
import type { Item } from '../lib/types';

/** Jetons MCP : le jeton en clair n'est affiché qu'une seule fois, à la création. */
export function TokensPage() {
  const { data } = useList<Item>('tokens');
  const qc = useQueryClient();
  const toast = useToast();
  const [form, setForm] = useState({ name: '', scope: 'write', days: '90' });
  const [created, setCreated] = useState<string | null>(null);
  const create = useMutation({
    mutationFn: () => api<{ token: string }>('/tokens', { body: form }),
    onSuccess: (r) => { setCreated(r.token); setForm({ ...form, name: '' }); qc.invalidateQueries({ queryKey: ['tokens'] }); },
    onError: (e) => toast(e instanceof ApiError ? Object.values(e.errors)[0] ?? e.message : 'Échec'),
  });
  const revoke = async (id: number) => {
    if (!window.confirm('Révoquer ce jeton ? Les clients qui l\'utilisent perdront l\'accès immédiatement.')) return;
    await api(`/tokens/${id}/revoke`, { method: 'POST' });
    qc.invalidateQueries({ queryKey: ['tokens'] });
    toast('Jeton révoqué');
  };
  const cmd = `claude mcp add --transport http portfolio ${location.origin}/_mcp --header "Authorization: Bearer ${created ?? '<jeton>'}"`;

  return (
    <>
      <div className="head"><div><h1>Jetons MCP</h1><div className="sub">Accès au serveur MCP <code>{location.origin}/_mcp</code> pour Claude.</div></div></div>
      <div className="card" style={{ marginBottom: 16 }}><div className="card-h">Nouveau jeton</div><div className="card-b">
        <form className="row" onSubmit={(e) => { e.preventDefault(); create.mutate(); }}>
          <label className="sr-only" htmlFor="t-name">Nom</label>
          <input id="t-name" placeholder="Nom (ex. Claude Code — portable)" value={form.name} onChange={(e) => setForm({ ...form, name: e.target.value })} style={{ maxWidth: 320 }} required />
          <label className="sr-only" htmlFor="t-scope">Droits</label>
          <select id="t-scope" value={form.scope} onChange={(e) => setForm({ ...form, scope: e.target.value })} style={{ width: 'auto' }}>
            <option value="write">Lecture + écriture</option><option value="read">Lecture seule</option>
          </select>
          <label className="sr-only" htmlFor="t-days">Validité</label>
          <select id="t-days" value={form.days} onChange={(e) => setForm({ ...form, days: e.target.value })} style={{ width: 'auto' }}>
            <option value="30">30 jours</option><option value="90">90 jours</option><option value="365">1 an</option><option value="">Sans expiration</option>
          </select>
          <button className="btn btn-primary" disabled={create.isPending}>Créer</button>
        </form>
        {created && <div className="alert alert-ok" style={{ marginTop: 12 }} role="status">
          <p><b>Copiez ce jeton maintenant :</b> il ne sera plus jamais affiché.</p>
          <pre className="code" style={{ margin: '8px 0' }}>{created}</pre>
          <p>Commande pour Claude Code :</p><pre className="code" style={{ marginTop: 6 }}>{cmd}</pre>
          <button className="btn btn-sm" style={{ marginTop: 8 }} onClick={() => navigator.clipboard.writeText(created).then(() => toast('Copié'))}>Copier le jeton</button>
        </div>}
      </div></div>
      <div className="card" style={{ overflowX: 'auto' }}>
        {!data?.items.length ? <div className="empty">Aucun jeton.</div> : (
          <table><thead><tr><th>Nom</th><th>Droits</th><th>Créé</th><th>Expire</th><th>Dernière utilisation</th><th /></tr></thead>
            <tbody>{data.items.map((t) => (
              <tr key={t.id}>
                <td>{String(t.name)}</td><td>{t.scope === 'write' ? 'Lecture + écriture' : 'Lecture'}</td>
                <td>{fmtDateTime(t.createdAt)}</td><td>{t.expiresAt ? fmtDateTime(t.expiresAt) : 'Jamais'}</td><td>{fmtDateTime(t.lastUsedAt)}</td>
                <td style={{ textAlign: 'right' }}>{t.revokedAt ? <span className="badge b-rejected">Révoqué</span> : <button className="btn btn-sm btn-danger" onClick={() => revoke(t.id)}>Révoquer</button>}</td>
              </tr>
            ))}</tbody></table>
        )}
      </div>
    </>
  );
}
