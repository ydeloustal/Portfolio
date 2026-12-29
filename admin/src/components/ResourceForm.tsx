import { zodResolver } from '@hookform/resolvers/zod';
import { useEffect } from 'react';
import { Controller, useForm } from 'react-hook-form';
import { ApiError, fmtDateTime } from '../lib/api';
import { buildSchema, toFormValues, toPayload } from '../lib/formSchema';
import { useList } from '../lib/hooks';
import type { FieldDef, Item, ResourceDef } from '../lib/types';
import { FileField } from './FileField';
import { ImagesField, type Shot } from './ImagesField';
import { MarkdownField } from './Markdown';
import { RichText } from './RichText';

interface Props {
  def: ResourceDef;
  item?: Partial<Item>;
  onSubmit: (payload: Record<string, unknown>) => Promise<unknown>;
  submitLabel?: string;
  variables?: Record<string, string>;
  only?: string[];
  extraActions?: React.ReactNode;
}

const WIDE: FieldDef['type'][] = ['text', 'markdown', 'html', 'file', 'images', 'json', 'tags'];

/** Formulaire généré depuis la description des champs ; erreurs du serveur affichées sous chaque champ. */
export function ResourceForm({ def, item, onSubmit, submitLabel = 'Enregistrer', variables, only, extraActions }: Props) {
  const fields = Object.fromEntries(Object.entries(def.fields).filter(([k]) => !only || only.includes(k)));
  const form = useForm<Record<string, unknown>>({ resolver: zodResolver(buildSchema(fields)) as never, defaultValues: toFormValues(fields, item) });
  const { register, handleSubmit, control, formState, setError, reset } = form;

  useEffect(() => { reset(toFormValues(fields, item)); }, [item]); // eslint-disable-line react-hooks/exhaustive-deps

  const submit = handleSubmit(async (values) => {
    try {
      await onSubmit(toPayload(fields, values));
    } catch (e) {
      if (e instanceof ApiError) {
        Object.entries(e.errors).forEach(([k, msg]) => setError(k in fields ? k : 'root', { message: msg }));
        if (!Object.keys(e.errors).length) setError('root', { message: e.message });
      } else setError('root', { message: 'Enregistrement impossible.' });
    }
  });

  return (
    <form className="form" onSubmit={submit} noValidate>
      {formState.errors.root && <div className="alert alert-err wide" role="alert" style={{ gridColumn: '1/-1' }}>{formState.errors.root.message}</div>}
      {Object.entries(fields).map(([name, f]) => {
        const id = 'f-' + name;
        const problem = formState.errors[name];
        // Une liste (captures) porte ses erreurs sur ses éléments : on montre la première.
        const err = (problem?.message ?? (Array.isArray(problem) ? problem.find(Boolean)?.label?.message : undefined)) as string | undefined;
        const cls = `field${WIDE.includes(f.type) ? ' wide' : ''}${err ? ' invalid' : ''}`;
        if (f.readonly) {
          const v = item?.[name];
          return (
            <div key={name} className={cls}>
              <span className="label">{f.label}</span>
              <span className="muted">{f.type === 'datetime' ? fmtDateTime(v) : f.type === 'json' ? <pre className="code">{JSON.stringify(v, null, 2)}</pre> : v && typeof v === 'object' ? (v as { label: string }).label : String(v ?? '—')}</span>
            </div>
          );
        }
        if (f.type === 'bool') {
          return <div key={name} className={cls}><label className="check"><input type="checkbox" {...register(name)} />{f.label}</label>{f.help && <span className="help">{f.help}</span>}</div>;
        }
        return (
          <div key={name} className={cls}>
            <label htmlFor={id}>{f.label}{f.required && <span aria-hidden="true"> *</span>}</label>
            {renderInput(id, name, f)}
            {f.help && <span className="help">{f.help}</span>}
            {err && <span className="error" role="alert">{err}</span>}
          </div>
        );
      })}
      <div className="actions">
        {extraActions}
        <button className="btn btn-primary" type="submit" disabled={formState.isSubmitting}>{formState.isSubmitting ? 'Enregistrement…' : submitLabel}</button>
      </div>
    </form>
  );

  function renderInput(id: string, name: string, f: FieldDef) {
    const invalid = { 'aria-invalid': Boolean(formState.errors[name]) };
    switch (f.type) {
      case 'text':
        return <textarea id={id} {...register(name)} {...invalid} />;
      case 'int':
        return <input id={id} type="number" {...register(name)} {...invalid} />;
      case 'date':
        return <input id={id} type="date" {...register(name)} {...invalid} />;
      case 'email':
        return <input id={id} type="email" {...register(name)} {...invalid} />;
      case 'url':
        return <input id={id} type="url" placeholder="https://" {...register(name)} {...invalid} />;
      case 'choice':
        return <select id={id} {...register(name)}>{Object.entries(f.choices ?? {}).map(([k, v]) => <option key={k} value={k}>{v}</option>)}</select>;
      case 'relation':
        return <Controller control={control} name={name} render={({ field }) => <RelationSelect id={id} resource={f.resource!} value={field.value as number | ''} onChange={field.onChange} />} />;
      case 'tags':
        return <Controller control={control} name={name} render={({ field }) => (
          <input id={id} defaultValue={(field.value as string[]).join(', ')} placeholder="Séparés par des virgules"
            onBlur={(e) => field.onChange(e.target.value.split(',').map((s) => s.trim()).filter(Boolean))} />
        )} />;
      case 'markdown':
        return <Controller control={control} name={name} render={({ field }) => <MarkdownField id={id} value={String(field.value ?? '')} onChange={field.onChange} />} />;
      case 'html':
        return <Controller control={control} name={name} render={({ field }) => <RichText id={id} value={String(field.value ?? '')} onChange={field.onChange} variables={variables} />} />;
      case 'file':
        return <Controller control={control} name={name} render={({ field }) => <FileField id={id} accept={f.accept ?? 'image'} value={String(field.value ?? '')} onChange={field.onChange} />} />;
      case 'images':
        return <Controller control={control} name={name} render={({ field }) => <ImagesField id={id} value={(field.value as Shot[] | null) ?? []} current={() => (form.getValues(name) as Shot[] | null) ?? []} onChange={field.onChange} />} />;
      case 'color':
        return <Controller control={control} name={name} render={({ field }) => <ColorField id={id} value={String(field.value ?? '')} onChange={field.onChange} invalid={Boolean(formState.errors[name])} />} />;
      default:
        return <input id={id} {...register(name)} {...invalid} />;
    }
  }
}

function RelationSelect({ id, resource, value, onChange }: { id: string; resource: string; value: number | ''; onChange: (v: number | '') => void }) {
  const { data } = useList<{ label?: string; name?: string }>(resource, { limit: '500' });
  return (
    <select id={id} value={value} onChange={(e) => onChange(e.target.value ? Number(e.target.value) : '')}>
      <option value="">—</option>
      {data?.items.map((o) => <option key={o.id} value={o.id}>{String(o.label ?? o.name ?? '#' + o.id)}</option>)}
    </select>
  );
}

/** Couleur : nuancier du navigateur et saisie #rrggbb ; vide = gris neutre sur le site. */
function ColorField({ id, value, onChange, invalid }: { id: string; value: string; onChange: (v: string) => void; invalid: boolean }) {
  const valid = /^#[0-9a-fA-F]{6}$/.test(value);
  return (
    <div className="color-field">
      <input type="color" aria-label="Choisir dans le nuancier" value={valid ? value : '#8a8a93'} onChange={(e) => onChange(e.target.value)} />
      <input id={id} value={value} placeholder="#rrggbb" maxLength={7} spellCheck={false} aria-invalid={invalid} onChange={(e) => onChange(e.target.value.trim())} />
      {value && <button type="button" className="btn btn-sm" onClick={() => onChange('')}>Aucune</button>}
    </div>
  );
}
