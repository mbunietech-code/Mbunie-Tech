import { notify } from '../../core/alerts';
import { ChangeDetectionStrategy, Component, inject, input, signal } from '@angular/core';
import { Router, RouterLink } from '@angular/router';
import { BRAND, EDUHUB_SSO_URL } from '../../data/site.data';
import { AdminApi, errorText } from '../admin-api';
import { Session } from '../session';

@Component({
  selector: 'nx-admin-login',
  imports: [RouterLink],
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `
    <main class="adm-root flex min-h-screen items-center justify-center bg-gradient-to-br from-ink-950 via-ink-900 to-ink-800 p-4">
      <form class="adm-card w-full max-w-sm !rounded-xl p-8 text-ink-950 shadow-2xl" (submit)="submit($event, email.value, password.value, remember.checked)">
        <h1 class="adm-title">{{ brand }} <span class="text-brand-600">Admin</span></h1>
        <p class="adm-sub">Sign in to manage the website.</p>
        <label class="nx-label mt-6" for="email">Email</label>
        <input #email id="email" class="nx-field" type="email" autocomplete="username" required />
        <label class="nx-label mt-4" for="password">Password</label>
        <input #password id="password" class="nx-field" type="password" autocomplete="current-password" required />
        <label class="mt-4 flex items-center gap-2 text-sm"><input #remember type="checkbox" class="h-4 w-4 accent-brand-600" /> Keep me signed in</label>
        @if (error()) { <p class="mt-4 rounded-md bg-red-50 p-3 text-sm font-semibold text-danger" role="alert">{{ error() }}</p> }
        <button class="nx-btn nx-btn--primary mt-6 w-full disabled:cursor-wait disabled:opacity-60" type="submit" [disabled]="busy()">{{ busy() ? 'Signing in…' : 'Sign in' }}</button>
        <a [href]="ssoUrl" class="mt-4 block w-full rounded-lg border border-mist-200 bg-white px-4 py-2.5 text-center text-sm font-semibold text-ink-950 shadow-sm transition hover:bg-mist-50">Sign in with MbunieEduHub</a>
        <a routerLink="/" class="mt-4 block text-center text-sm font-bold text-brand-700">Back to the website</a>
      </form>
    </main>
  `,
})
export class LoginPage {
  readonly next = input<string>();
  private readonly api = inject(AdminApi);
  private readonly session = inject(Session);
  private readonly router = inject(Router);
  protected readonly brand = BRAND.name;
  protected readonly ssoUrl = EDUHUB_SSO_URL;
  protected readonly busy = signal(false);
  protected readonly error = signal('');

  protected async submit(event: Event, email: string, password: string, remember: boolean): Promise<void> {
    event.preventDefault();
    if (!email || !password) { this.error.set('Enter your email and password.'); return; }
    this.busy.set(true);
    this.error.set('');
    try {
      await this.api.csrf();
      this.session.user.set((await this.api.login(email, password, remember)).user);
      const next = this.next();
      // Only ever return to a dashboard address.
      void notify.success(`Signed in as ${this.session.user()?.name}.`);
      await this.router.navigateByUrl(next && /^\/admin(\/|$)/.test(next) ? next : '/admin');
    } catch (error) {
      this.error.set(errorText(error));
      void notify.error(errorText(error));
    } finally {
      this.busy.set(false);
    }
  }
}
