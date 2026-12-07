import DOMPurify from 'dompurify';
import { marked } from 'marked';
import { useState } from 'react';

export const renderMarkdown = (md: string) => DOMPurify.sanitize(marked.parse(md, { async: false }) as string);

/** Éditeur markdown avec onglet d'aperçu. */
export function MarkdownField({ id, value, onChange }: { id: string; value: string; onChange: (v: string) => void }) {
  const [preview, setPreview] = useState(false);
  return (
    <div className="editor">
      <div className="bar" role="toolbar">
        <button type="button" aria-pressed={!preview} onClick={() => setPreview(false)}>Écrire</button>
        <button type="button" aria-pressed={preview} onClick={() => setPreview(true)}>Aperçu</button>
      </div>
      {preview ? (
        <div className="prose" style={{ padding: 14, minHeight: 240 }} dangerouslySetInnerHTML={{ __html: renderMarkdown(value) }} />
      ) : (
        <textarea id={id} value={value} onChange={(e) => onChange(e.target.value)} style={{ border: 0, minHeight: 280, borderRadius: '0 0 6px 6px', fontFamily: 'ui-monospace,monospace', fontSize: 13 }} />
      )}
    </div>
  );
}
