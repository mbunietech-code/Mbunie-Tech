import { Injectable, signal } from '@angular/core';

export interface PublicUser {
  id: number;
  name: string;
  email: string;
  type: 'staff' | 'client';
  redirect: string;
}

export interface ClientServiceRequest {
  id: number;
  service: string;
  title: string;
  message: string;
  budget: string | null;
  timeline: string | null;
  status: string;
  createdAt: string;
}

export class ApiRequestError extends Error {
  constructor(
    readonly status: number,
    readonly data: { message?: string; errors?: Record<string, string | string[]> } | null,
  ) {
    super(data?.message ?? 'Request failed. Please try again.');
  }
}

function readCookie(name: string): string {
  if (typeof document === 'undefined') return '';
  const match = document.cookie.match(new RegExp(`(?:^|; )${name}=([^;]*)`));
  return match ? decodeURIComponent(match[1]) : '';
}

/**
 * Session-based auth for the public site: clients and staff share one login.
 * The session cookie is HttpOnly; the CSRF token is sent on every write.
 */
@Injectable({ providedIn: 'root' })
export class ClientAuthService {
  readonly user = signal<PublicUser | null>(null);
  readonly ready = signal(false);

  constructor() {
    void this.refresh();
  }

  async refresh(): Promise<void> {
    try {
      const response = await fetch('/api/auth/me', {
        headers: { Accept: 'application/json' },
        credentials: 'same-origin',
      });
      if (response.ok) {
        const data = (await response.json()) as { user?: PublicUser };
        this.user.set(data.user ?? null);
      } else {
        this.user.set(null);
      }
    } catch {
      this.user.set(null);
    } finally {
      this.ready.set(true);
    }
  }

  private async csrf(): Promise<string> {
    if (!readCookie('XSRF-TOKEN')) {
      await fetch('/api/auth/csrf', { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
    }
    return readCookie('XSRF-TOKEN');
  }

  private async request<T>(path: string, init: RequestInit = {}, retry = true): Promise<T> {
    const method = (init.method ?? 'GET').toUpperCase();
    const headers = new Headers(init.headers);
    headers.set('Accept', 'application/json');
    if (method !== 'GET') {
      headers.set('X-XSRF-TOKEN', await this.csrf());
    }
    const response = await fetch(path, { ...init, headers, credentials: 'same-origin' });
    if (response.status === 419 && retry && method !== 'GET') {
      await fetch('/api/auth/csrf', { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
      return this.request<T>(path, init, false);
    }
    const data = response.status === 204 ? null : await response.json().catch(() => null);
    if (!response.ok) throw new ApiRequestError(response.status, data);
    return data as T;
  }

  private json(body: unknown): RequestInit {
    return {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(body),
    };
  }

  async login(email: string, password: string, remember = false): Promise<PublicUser> {
    const data = await this.request<{ user: PublicUser; redirect: string }>('/api/auth/login', this.json({ email, password, remember }));
    this.user.set(data.user);
    return data.user;
  }

  async sso(token: string): Promise<PublicUser> {
    const data = await this.request<{ user: PublicUser; redirect: string }>('/api/auth/sso', this.json({ token }));
    this.user.set(data.user);
    return data.user;
  }

  /** `verify` means the account exists but its email must be confirmed before signing in. */
  async register(body: Record<string, unknown>): Promise<{ user: PublicUser | null; redirect: string; verify?: boolean }> {
    const data = await this.request<{ user: PublicUser | null; redirect: string; verify?: boolean }>('/api/auth/register', this.json(body));
    if (data.user) this.user.set(data.user);
    return data;
  }

  forgotPassword(email: string): Promise<{ message: string }> {
    return this.request('/api/auth/forgot-password', this.json({ email }));
  }

  resetPassword(body: Record<string, string>): Promise<{ message: string }> {
    return this.request('/api/auth/reset-password', this.json(body));
  }

  resendVerification(email: string): Promise<{ message: string }> {
    return this.request('/api/auth/resend-verification', this.json({ email }));
  }

  async logout(): Promise<string | null> {
    let logoutUrl: string | null = null;
    try {
      const data = await this.request<{ logout_url?: string | null }>('/api/auth/logout', this.json({}));
      logoutUrl = data?.logout_url ?? null;
    } finally {
      this.user.set(null);
    }
    return logoutUrl;
  }

  async requests(): Promise<ClientServiceRequest[]> {
    const data = await this.request<{ data: ClientServiceRequest[] }>('/api/client/requests');
    return data.data;
  }

  async createRequest(body: Record<string, unknown>): Promise<ClientServiceRequest> {
    return this.request<ClientServiceRequest>('/api/client/requests', this.json(body));
  }
}
