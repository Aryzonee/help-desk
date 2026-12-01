/** Envelope retornado pela API. */
export interface ApiResponse<T> {
  success: boolean;
  data: T;
  meta?: PageMeta;
  message?: string;
  errors?: Record<string, string>;
}

export interface PageMeta {
  page: number;
  per_page: number;
  total: number;
  total_pages: number;
}

export interface Paged<T> {
  data: T[];
  meta: PageMeta;
}

// ------------------------------------------------------------------ Auth
export interface LoginResponse {
  access_token: string;
  refresh_token: string;
  token_type: string;
  expires_in: number;
}

export type Role = 'admin' | 'analyst' | 'customer';

export const ROLE_LABELS: Record<Role, string> = {
  admin: 'Administrador',
  analyst: 'Analista',
  customer: 'Cliente',
};

export interface MeResponse {
  user: User;
  customer_id: number | null;
}

// ------------------------------------------------------------------ Users
export interface User {
  id: number;
  name: string;
  email: string;
  role: Role;
  role_label: string;
  is_active: boolean;
  created_at: string;
}

// -------------------------------------------------------------- Customers
export interface Customer {
  id: number;
  user_id: number | null;
  name: string;
  email: string;
  document: string;
  phone: string | null;
  is_active: boolean;
  created_at: string;
}

// ------------------------------------------------------------- Categories
export interface Category {
  id: number;
  name: string;
  description: string | null;
  parent_id: number | null;
  is_active: boolean;
  created_at: string;
}

// --------------------------------------------------------------- Tickets
export type TicketStatus = 'open' | 'in_progress' | 'waiting_customer' | 'resolved' | 'closed';
export type TicketPriority = 'low' | 'medium' | 'high' | 'urgent';

export const STATUS_LABELS: Record<TicketStatus, string> = {
  open: 'Aberto',
  in_progress: 'Em andamento',
  waiting_customer: 'Aguardando cliente',
  resolved: 'Resolvido',
  closed: 'Fechado',
};

export const PRIORITY_LABELS: Record<TicketPriority, string> = {
  low: 'Baixa',
  medium: 'Média',
  high: 'Alta',
  urgent: 'Urgente',
};

export interface TicketListItem {
  id: number;
  number: string;
  subject: string;
  customer_id: number;
  customer_name: string;
  category_id: number | null;
  category_name: string | null;
  assigned_to: number | null;
  assigned_name: string | null;
  status: TicketStatus;
  status_label: string;
  priority: TicketPriority;
  priority_label: string;
  due_at: string | null;
  closed_at: string | null;
  created_at: string;
}

export interface TicketDetail extends TicketListItem {
  description: string;
  created_by: number;
}

export interface HistoryEntry {
  ticket_id: number;
  user_id: number | null;
  user_name: string | null;
  action: string;
  action_label: string;
  description: string;
  created_at: string;
}

export interface TicketDetailResponse {
  ticket: TicketDetail;
  history: HistoryEntry[];
}

// ------------------------------------------------------------- Attachments
export interface Attachment {
  id: number;
  ticket_id: number;
  uploader_id: number;
  original_name: string;
  mime_type: string;
  size_bytes: number;
  created_at: string;
}

// -------------------------------------------------------------- Dashboard
export interface Indicators {
  totals: Record<string, number>;
  by_status: { status: string; total: string }[];
  by_priority: { priority: string; total: string }[];
  by_category: { id: number; name: string; total: string }[];
  per_analyst: { id: number; name: string; total: string }[];
  recent: {
    id: number;
    number: string;
    subject: string;
    status: TicketStatus;
    priority: TicketPriority;
    customer_name: string;
    created_at: string;
  }[];
}

// ---------------------------------------------------------------- Reports
export type ReportType = 'by_status' | 'by_priority' | 'by_category' | 'by_analyst';

export const REPORT_TYPE_LABELS: Record<ReportType, string> = {
  by_status: 'Por status',
  by_priority: 'Por prioridade',
  by_category: 'Por categoria',
  by_analyst: 'Por analista',
};

export interface ReportRow {
  label: string;
  total: string;
  avg_hours?: string;
}

export interface ReportResult {
  type: ReportType;
  type_label: string;
  rows: ReportRow[];
  totals: { rows: number; tickets: number };
}