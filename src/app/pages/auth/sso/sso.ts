import { ChangeDetectionStrategy, Component, OnInit, inject, signal } from '@angular/core';
import { ActivatedRoute, Router, RouterLink } from '@angular/router';
import { ApiRequestError, ClientAuthService } from '../../../core/services/client-auth.service';

/** Receives a short-lived SSO token from MbunieEduHub and opens a client or staff session. */
@Component({
  selector: 'nx-sso-callback-page',
  imports: [RouterLink],
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `
    <main class="flex min-h-screen items-center justify-center bg-mist-50 p-4 text-ink-950">
      <section class="nx-card w-full max-w-md p-8 text-center">
        <img src="/images/logo-192.png" alt="MbunieTech logo" class="mx-auto mb-4 h-12 w-12 rounded-xl object-contain" />
        @if (error()) {
          <h1 class="nx-h3">Sign-in failed</h1>
          <p class="mt-3 text-sm text-mist-600" role="alert">{{ error() }}</p>
          <a routerLink="/login" class="nx-btn nx-btn--primary mt-6 w-full">Back to sign in</a>
        } @else {
          <div class="mx-auto h-9 w-9 animate-spin rounded-full border-2 border-mist-200 border-t-brand-500" aria-hidden="true"></div>
          <h1 class="nx-h3 mt-5">Signing you in…</h1>
          <p class="mt-2 text-sm text-mist-600">Opening your MbunieTech workspace.</p>
        }
      </section>
    </main>
  `,
})
export class SsoCallbackPage implements OnInit {
  private readonly auth = inject(ClientAuthService);
  private readonly router = inject(Router);
  private readonly route = inject(ActivatedRoute);
  protected readonly error = signal('');

  ngOnInit(): void {
    void this.run();
  }

  private async run(): Promise<void> {
    const token = this.route.snapshot.queryParamMap.get('token') ?? '';
    const next = this.route.snapshot.queryParamMap.get('next');
    if (!token) {
      this.error.set('The sign-in link is missing its token.');
      return;
    }
    // Keep the one-time token out of the address bar and browser history.
    if (typeof window !== 'undefined') {
      window.history.replaceState({}, '', this.router.url.split('?')[0]);
    }
    try {
      const user = await this.auth.sso(token);
      const safeNext = next && next.startsWith('/') && !next.startsWith('//') ? next : null;
      await this.router.navigateByUrl(safeNext ?? user.redirect);
    } catch (error) {
      if (error instanceof ApiRequestError) {
        const errors = error.data?.errors ?? {};
        const first = errors['token'];
        this.error.set(Array.isArray(first) ? first[0] : first ?? error.data?.message ?? 'This sign-in link is invalid or has expired.');
      } else {
        this.error.set('This sign-in link is invalid or has expired.');
      }
    }
  }
}
