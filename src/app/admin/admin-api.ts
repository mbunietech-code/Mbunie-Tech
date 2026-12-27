/**
 * Everything the dashboard asks of the server. The contract is documented for
 * backend developers in docs/ADMIN_API.md — change both together.
 */
import { HttpClient, HttpErrorResponse, HttpParams } from '@angular/common/http';
import { Injectable, inject } from '@angular/core';
import { firstValueFrom } from 'rxjs';

export type FieldType =
  | 'text' | 'textarea' | 'email' | 'link' | 'image' | 'color' | 'number'
  | 'toggle' | 'select' | 'icon' | 'slug' | 'strings' | 'group' | 'list';

export interface Field {
  type: FieldType;
  label: string;
  help?: string;
  required?: boolean;
  min?: number;
  max?: number;
  options?: Record<string, string>;
  fields?: Record<string, Field>;
  /** list: singular noun, and the child field used as each entry's heading */
  item?: string;
  title?: string;
}

export interface Section { label: string; help?: string; fields: Record<string, Field>; }

export interface Schema {
  siteUrl: string;
  groups: Record<string, string[]>;
  sections: Record<string, Section>;
  icons: string[];
}

export type Data = Record<string, unknown>;
export interface Content { key: string; data: Data; updatedAt: string | null; updatedBy: string | null; }
export interface Version { id: number; createdAt: string; user: string | null; note: string | null; }
export interface User { id: number; name: string; email: string; permissions: string[]; }

export const MESSAGE_STATUSES = ['new', 'in_progress', 'replied', 'closed', 'spam'] as const;
export type MessageStatus = (typeof MESSAGE_STATUSES)[number];

export interface Message {
  id: number; name: string; email: string; service: string | null; message: string;
  status: MessageStatus; notes: string | null; createdAt: string;
}

export const BOOKING_STATUSES = ['new', 'confirmed', 'done', 'cancelled'] as const;
export type BookingStatus = (typeof BOOKING_STATUSES)[number];
export interface Booking {
  id: number; name: string; email: string; phone: string | null; topic: string; message: string | null;
  startsAt: string; status: BookingStatus; notes: string | null; createdAt: string;
}

export interface InstagramState {
  connected: boolean;
  error: string | null;
  data: {
    username: string; followers: number; following: number; posts: number; syncedAt: string;
    recent: { id: string; caption: string; type: string; url: string | null; likes: number; comments: number; postedAt: string | null }[];
  } | null;
}

export interface Idea {
  id: number; name: string; email: string; phone: string | null; category: string; title: string;
  description: string; status: MessageStatus; notes: string | null; attachmentName: string | null;
  createdAt: string;
}
export interface ServiceRequest {
  id: number; name: string | null; email: string | null; company: string | null; phone: string | null;
  service: string; title: string; message: string; budget: string | null; timeline: string | null;
  status: MessageStatus; notes: string | null; createdAt: string;
}
export interface SharedFile {
  id: number; title: string; note: string | null; fileName: string; mime: string | null; size: number;
  sharedById: number; sharedBy: string | null; recipientId: number | null; recipientName: string | null; createdAt: string;
}
export interface StaffOption { id: number; name: string; email: string; }
export interface Account {
  id: number; name: string; email: string; status: 'active' | 'invited' | 'suspended';
  roles: Role[]; lastLoginAt: string | null;
}
export interface Role { id: number; name: string; }
export interface Analytics {
  days: number; visits: number; views: number; averageSeconds: number;
  pages: { path: string; views: number; seconds: number }[];
  sections: { path: string; section: string; seconds: number }[];
  countries: { code: string | null; visits: number }[];
  devices: { device: 'mobile' | 'desktop'; visits: number }[];
}
export interface ClientAccount {
  id: number; name: string; email: string; company: string | null; phone: string | null;
  registeredAt: string | null; lastLoginAt: string | null;
}
export interface ClientPage extends Page<ClientAccount> {
  stats: { total: number; newThisMonth: number; activeThisMonth: number };
}
export interface Page<T> { data: T[]; meta: { currentPage: number; lastPage: number; total: number }; }

export interface Overview {
  counts: { newMessages: number; newBookings: number; newIdeas: number; services: number; projects: number; products: number };
  recentMessages: Message[];
  recentActivity: { id: number; action: string; user: string | null; createdAt: string }[];
}

const BASE = '/api/admin';

@Injectable()
export class AdminApi {
  private readonly http = inject(HttpClient);

  private get<T>(path: string, params?: Record<string, string | number>): Promise<T> {
    let query = new HttpParams();
    for (const [key, value] of Object.entries(params ?? {})) if (value !== '') query = query.set(key, value);
    return firstValueFrom(this.http.get<T>(BASE + path, { params: query }));
  }
  private post<T>(path: string, body: unknown = {}): Promise<T> {
    return firstValueFrom(this.http.post<T>(BASE + path, body));
  }
  private put<T>(path: string, body: unknown): Promise<T> {
    return firstValueFrom(this.http.put<T>(BASE + path, body));
  }

  csrf = () => this.get<void>('/csrf');
  me = () => this.get<{ user: User }>('/me');
  login = (email: string, password: string, remember: boolean) => this.post<{ user: User }>('/login', { email, password, remember });
  sso = (token: string) => this.post<{ user: User }>('/sso', { token });
  logout = () => this.post<{ logout_url?: string | null }>('/logout');
  password = (body: { current_password: string; password: string; password_confirmation: string }) => this.put<void>('/password', body);

  overview = () => this.get<Overview>('/overview');
  schema = () => this.get<Schema>('/schema');
  content = (key: string) => this.get<Content>(`/content/${key}`);
  publish = (key: string, data: Data) => this.put<Content>(`/content/${key}`, { data });
  versions = (key: string) => this.get<{ versions: Version[] }>(`/content/${key}/versions`);
  restore = (key: string, id: number) => this.post<Content>(`/content/${key}/versions/${id}/restore`);
  reset = (key: string) => this.post<Content>(`/content/${key}/reset`);
  upload(file: File): Promise<{ url: string }> {
    const body = new FormData();
    body.append('file', file);
    return this.post<{ url: string }>('/media', body);
  }

  messages = (params: { status: string; q: string; page: number }) => this.get<Page<Message>>('/messages', params);
  updateMessage = (id: number, status: MessageStatus, notes: string) => this.put<Message>(`/messages/${id}`, { status, notes });

  serviceRequests = (params: { status: string; q: string; page: number }) => this.get<Page<ServiceRequest>>('/service-requests', params);
  updateServiceRequest = (id: number, status: MessageStatus, notes: string) => this.put<ServiceRequest>(`/service-requests/${id}`, { status, notes });


  bookings = (params: { status: string; q: string; page: number }) => this.get<Page<Booking>>('/bookings', params);
  updateBooking = (id: number, status: BookingStatus, notes: string) => this.put<Booking>(`/bookings/${id}`, { status, notes });

  ideas = (params: { status: string; q: string; page: number }) => this.get<Page<Idea>>('/ideas', params);
  updateIdea = (id: number, status: MessageStatus, notes: string) => this.put<Idea>(`/ideas/${id}`, { status, notes });
  attachmentUrl = (id: number) => `${BASE}/ideas/${id}/attachment`;

  files = (params: { q: string; page: number }) => this.get<Page<SharedFile>>('/files', params);
  fileRecipients = () => this.get<{ data: StaffOption[] }>('/files/recipients');
  fileSsoLink = () => this.get<{ url: string }>('/files/sso-link');
  shareFile = (body: FormData) => this.post<SharedFile>('/files', body);
  deleteFile = (id: number) => firstValueFrom(this.http.delete<void>(`${BASE}/files/${id}`));
  fileUrl = (id: number) => `${BASE}/files/${id}/download`;

  users = (params: { q: string; page: number }) => this.get<Page<Account>>('/users', params);
  clients = (params: { q: string; page: number }) => this.get<ClientPage>('/clients', params);
  instagram = () => this.get<InstagramState>('/instagram');
  refreshInstagram = () => this.post<InstagramState>('/instagram/refresh');
  analytics = (days: number) => this.get<Analytics>('/analytics', { days });
  roles = () => this.get<{ data: Role[] }>('/roles');
  invite = (name: string, email: string) => this.post<{ user: Account; inviteLink: string }>('/users', { name, email });
  reinvite = (id: number) => this.post<{ inviteLink: string }>(`/users/${id}/invite`);
  setStatus = (id: number, status: 'active' | 'suspended') => this.put<Account>(`/users/${id}/status`, { status });
  setRoles = (id: number, roles: number[]) => this.put<Account>(`/users/${id}/roles`, { roles });
}

/** Field errors from a 422, keyed by path (e.g. `data.items.0.title`). */
export function fieldErrors(error: unknown): Record<string, string> {
  if (!(error instanceof HttpErrorResponse) || error.status !== 422) return {};
  const errors = (error.error?.errors ?? {}) as Record<string, string | string[]>;
  return Object.fromEntries(Object.entries(errors).map(([k, v]) => [k, Array.isArray(v) ? v[0] : v]));
}

export function errorText(error: unknown): string {
  if (!(error instanceof HttpErrorResponse)) return 'Something went wrong. Please try again.';
  if (error.status === 0 || error.status >= 500) return 'The server cannot be reached. Check that the backend is running.';
  if (error.status === 403) return error.error?.message ?? 'You do not have permission to do that.';
  if (error.status === 419) return 'Your session expired. Reload the page and sign in again.';
  if (error.status === 429) return 'Too many attempts. Wait a minute and try again.';
  const first = Object.values(fieldErrors(error))[0];
  return first ?? error.error?.message ?? `Request failed (${error.status}).`;
}
