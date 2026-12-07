import { useQuery, useQueryClient } from '@tanstack/react-query';
import { Link, useNavigate } from '@tanstack/react-router';
import { useEffect, useState } from 'react';
import { ResourceForm } from '../components/ResourceForm';
import { useToast } from '../components/Toast';
import { api } from '../lib/api';
import { useList, useSchema } from '../lib/hooks';
import type { Application, Item } from '../lib/types';

/** Modèle de lettre : éditeur avec variables + aperçu en direct sur une vraie candidature. */
export function TemplateEditor({ id }: { id: string }) {
  const { data: schema } = useSchema();
  const isNew = id === 'new';
  const { data: item } = useQuery({ queryKey: ['letter_templates', id], queryFn: () => api<Item>(`/letter_templates/${id}`), enabled: !isNew });
  const { data: apps } = useList<Application>('applications', { limit: '200' });
  const [appId, setAppId] = useState('');
  const [preview, setPreview] = useState('');
  const qc = useQueryClient();
  const toast = useToast();
  const navigate = useNavigate();

  useEffect(() => {
    const body = String(item?.body ?? '');
    if (!body) return;
    const t = window.setTimeout(() => api<{ html: string }>('/letters/preview', { body: { body, applicationId: appId || null } }).then((r) => setPreview(r.html)), 250);
    return () => window.clearTimeout(t);
  }, [item, appId]);

  if (!schema || (!isNew && !item)) return <div className="empty">Chargement…</div>;
  const save = async (p: Record<string, unknown>) => {
    const saved = await api<Item>(isNew ? '/letter_templates' : `/letter_templates/${id}`, { method: isNew ? 'POST' : 'PATCH', body: p });
    qc.setQueryData(['letter_templates', String(saved.id)], saved);
    qc.invalidateQueries({ queryKey: ['letter_templates', 'list'] });
    toast('Modèle enregistré');
    if (isNew) navigate({ to: '/lettres/$id', params: { id: String(saved.id) } });
  };
  return (
    <>
      <div className="head"><div><div className="sub"><Link to="/lettres">Modèles de lettre</Link> /</div><h1>{isNew ? 'Nouveau modèle' : String(item?.name)}</h1></div></div>
      <div className="grid2">
        <div className="card"><div className="card-b"><ResourceForm def={schema.resources.letter_templates} item={item} onSubmit={save} variables={schema.letterVariables} /></div></div>
        <section className="card" aria-labelledby="h-prev">
          <div className="card-h" id="h-prev">Aperçu
            <select aria-label="Candidature pour l'aperçu" value={appId} onChange={(e) => setAppId(e.target.value)} style={{ width: 'auto', height: 28, minHeight: 28 }}>
              <option value="">Variables non remplies</option>
              {apps?.items.map((a) => <option key={a.id} value={a.id}>{a.label}</option>)}
            </select>
          </div>
          <div className="card-b">
            <p className="muted" style={{ marginBottom: 8 }}>Enregistrez pour mettre l'aperçu à jour.</p>
            <div className="paper prose" dangerouslySetInnerHTML={{ __html: preview }} />
            <h3 style={{ margin: '16px 0 6px', fontSize: 13 }}>Variables disponibles</h3>
            <ul className="list">{Object.entries(schema.letterVariables).map(([k, v]) => <li key={k} style={{ padding: '4px 0' }}><code>{`{{${k}}}`}</code><span className="muted">{v}</span></li>)}</ul>
          </div>
        </section>
      </div>
    </>
  );
}
