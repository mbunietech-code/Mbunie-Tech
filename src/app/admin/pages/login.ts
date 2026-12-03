import { ChangeDetectionStrategy, Component, inject, input, signal } from '@angular/core';
import { Router, RouterLink } from '@angular/router';
import { BRAND } from '../../data/site.data';
import { AdminApi, errorText } from '../admin-api';
import { Session } from '../session';

@Component({
  selector: 'nx-admin-login',
  imports: [RouterLink],
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `
    <main class="flex min-h-screen items-center justify-center bg-ink-950 p-4">
      <form class="w-full max-w-sm rounded-lg bg-white p-7 text-ink-950" (submit)="submit($event, email.value, password.value, remember.checked)">
        <h1 class="font-display text-2xl font-extrabold">{{ brand }} <span class="text-brand-600">Admin</span></h1>
        <p class="mt-1 text-sm text-mist-600">Sign in to manage the website.</p>
        <label class="nx-label mt-6" for="email">Email</label>
        <input #email id="email" class="nx-field" type="email" autocomplete="username" required />
        <label class="nx-label mt-4" for="password">Password</label>
        <input #password id="password" class="nx-field" type="password" autocomplete="current-password" required />
        <label class="mt-4 flex items-center gap-2 text-sm"><input #remember type="checkbox" class="h-4 w-4 accent-brand-600" /> Keep me signed in</label>
        @if (error()) { <p class="nx-field-error mt-3" role="alert">{{ error() }}</p> }
        <button class="nx-btn nx-btn--primary mt-5 w-full disabled:opacity-60" type="submit" [disabled]="busy()">{{ busy() ? 'Signing in…' : 'Sign in' }}</button>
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
      await this.router.navigateByUrl(next && /^\/admin(\/|$)/.test(next) ? next : '/admin');
    } catch (error) {
      this.error.set(errorText(error));
    } finally {
      this.busy.set(false);
    }
  }
}
