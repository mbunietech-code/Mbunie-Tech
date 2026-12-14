import { ChangeDetectionStrategy, Component, inject, signal } from '@angular/core';
import { ActivatedRoute, Router, RouterLink } from '@angular/router';
import { AdminApi, errorText } from '../admin-api';
import { Session } from '../session';

/** Receives a short-lived SSO token from MbunieEduHub and opens the dashboard session. */
@Component({
  selector: 'nx-admin-sso',
  imports: [RouterLink],
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `
    <main class="adm-root flex min-h-screen items-center justify-center bg-gradient-to-br from-ink-950 via-ink-900 to-ink-800 p-4">
      <div class="adm-card w-full max-w-sm rounded-xl p-8 text-center text-ink-950 shadow-2xl">
        @if (error()) {
          <h1 class="adm-title">Sign-in failed</h1>
          <p class="mt-3 text-sm text-mist-600" role="alert">{{ error() }}</p>
          <a routerLink="/admin/login" class="nx-btn nx-btn--primary mt-6 w-full">Back to sign in</a>
        } @else {
          <div class="mx-auto h-9 w-9 animate-spin rounded-full border-2 border-mist-200 border-t-brand-500" aria-hidden="true"></div>
          <h1 class="adm-title mt-5">Signing you in…</h1>
          <p class="mt-2 text-sm text-mist-600">Opening your MbunieTech dashboard.</p>
        }
      </div>
    </main>
  `,
})
export class AdminSsoPage {
  private readonly api = inject(AdminApi);
  private readonly session = inject(Session);
  private readonly router = inject(Router);
  private readonly route = inject(ActivatedRoute);
  protected readonly error = signal('');

  constructor() {
    void this.run();
  }

  private async run(): Promise<void> {
    const token = this.route.snapshot.queryParamMap.get('token') ?? '';
    if (!token) {
      this.error.set('The sign-in link is missing its token.');
      return;
    }
    // Keep the one-time token out of the address bar and browser history.
    if (typeof window !== 'undefined') {
      window.history.replaceState({}, '', this.router.url.split('?')[0]);
    }
    try {
      await this.api.csrf();
      const result = await this.api.sso(token);
      this.session.user.set(result.user);
      const next = this.route.snapshot.queryParamMap.get('next');
      await this.router.navigateByUrl(next && /^\/admin(\/|$)/.test(next) ? next : '/admin');
    } catch (error) {
      this.error.set(errorText(error));
    }
  }
}
