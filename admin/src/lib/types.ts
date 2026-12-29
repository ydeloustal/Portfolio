export type FieldType =
  | 'string' | 'text' | 'markdown' | 'html' | 'email' | 'url' | 'int' | 'bool'
  | 'date' | 'datetime' | 'tags' | 'choice' | 'relation' | 'file' | 'images' | 'json' | 'color';

export interface FieldDef {
  type: FieldType;
  label: string;
  required?: boolean;
  readonly?: boolean;
  list?: boolean;
  help?: string;
  choices?: Record<string, string>;
  resource?: string;
  accept?: 'image' | 'pdf';
  cast?: 'int';
  /** Valeur d'une case à cocher dans un nouveau formulaire. */
  default?: boolean;
}

export interface ResourceDef {
  label: string;
  singular: string;
  title: string;
  fields: Record<string, FieldDef>;
  order: Record<string, 'ASC' | 'DESC'>;
  singleton?: boolean;
  readonly?: boolean;
  creatable?: boolean;
  deletable?: boolean;
  sortable?: boolean;
}

export interface Schema {
  resources: Record<string, ResourceDef>;
  letterVariables: Record<string, string>;
  eventTypes: Record<string, string>;
  user: string;
}

export type Relation = { id: number; label: string } | null;
export type Item = { id: number } & Record<string, unknown>;
export interface Page<T = Item> { items: T[]; total: number }

export interface Application extends Item {
  jobTitle: string;
  status: string;
  statusLabel: string;
  label: string;
  type: string;
  source: string;
  company: Relation;
  contact: Relation;
  sentAt: string | null;
  nextFollowUpAt: string | null;
  responseAt: string | null;
  priority: number;
  followUpCount: number;
  updatedAt: string;
}

export interface AppEvent { id: number; type: string; occurredAt: string; note: string | null }

export interface Letter extends Item { subject: string; body: string; variables: Record<string, string>; updatedAt: string }

export interface Stats {
  total: number;
  byStatus: Record<string, number>;
  sent: number;
  answered: number;
  responseRate: number;
  pending: number;
  dueFollowUps: number;
  unreadMessages: number;
  upcomingInterviews: { applicationId: number; label: string; at: string; note: string | null }[];
}
