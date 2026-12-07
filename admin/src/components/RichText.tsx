import { EditorContent, useEditor, useEditorState } from '@tiptap/react';
import StarterKit from '@tiptap/starter-kit';
import { useEffect } from 'react';

interface Props {
  value: string;
  onChange: (html: string) => void;
  variables?: Record<string, string>;
  id?: string;
}

/** Éditeur de texte riche (Tiptap) ; les variables {{…}} s'insèrent d'un clic. */
export function RichText({ value, onChange, variables, id }: Props) {
  const editor = useEditor({
    extensions: [StarterKit.configure({ heading: false, codeBlock: false, code: false, blockquote: false, horizontalRule: false })],
    content: value,
    onUpdate: ({ editor }) => onChange(editor.getHTML()),
    editorProps: { attributes: { 'aria-label': 'Texte', ...(id ? { id } : {}) } },
  });
  const state = useEditorState({
    editor,
    selector: ({ editor }) => ({ bold: editor?.isActive('bold') ?? false, italic: editor?.isActive('italic') ?? false, list: editor?.isActive('bulletList') ?? false }),
  });

  useEffect(() => {
    if (editor && value !== editor.getHTML()) editor.commands.setContent(value, { emitUpdate: false });
  }, [value, editor]);

  if (!editor) return null;
  return (
    <div className="editor">
      <div className="bar" role="toolbar" aria-label="Mise en forme">
        <button type="button" aria-pressed={state?.bold} onClick={() => editor.chain().focus().toggleBold().run()}><b>G</b></button>
        <button type="button" aria-pressed={state?.italic} onClick={() => editor.chain().focus().toggleItalic().run()}><i>I</i></button>
        <button type="button" aria-pressed={state?.list} onClick={() => editor.chain().focus().toggleBulletList().run()}>• Liste</button>
        {variables && Object.entries(variables).map(([k, label]) => (
          <button key={k} type="button" className="var" title={label} onClick={() => editor.chain().focus().insertContent(`{{${k}}}`).run()}>{`{{${k}}}`}</button>
        ))}
      </div>
      <EditorContent editor={editor} />
    </div>
  );
}
