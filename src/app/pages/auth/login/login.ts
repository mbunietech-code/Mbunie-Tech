import { notify } from '../../../core/alerts';
import { ChangeDetectionStrategy, Component, inject, signal } from '@angular/core';
import { Title } from '@angular/platform-browser';
import { FormBuilder, ReactiveFormsModule, Validators } from '@angular/forms';
import { ActivatedRoute, Router, RouterLink } from '@angular/router';
import { ButtonDirective } from '../../../core/directives/button.directive';
import { ApiRequestError, ClientAuthService } from '../../../core/services/client-auth.service';
import { BRAND, EDUHUB_SSO_URL } from '../../../data/site.data';
import { NxIcon } from '../../../shared/components/nx-icon/nx-icon';
import { NxAuthShell } from '../../../shared/components/auth-shell/auth-shell';

@Component({
  selector: 'nx-login-page',
  imports: [RouterLink, ReactiveFormsModule, ButtonDirective, NxIcon, NxAuthShell],
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `
    <nx-auth-shell
      title="Sign in"
      description="One account for clients and staff. Enter your email and password to continue."
      [points]="['Request services and follow every request', 'Staff go straight to the admin dashboard', 'MbunieEduHub members can use their existing account']"
    >
          <p class="nx-eyebrow nx-eyebrow--light">Account</p>
          <h2 class="nx-h3 mt-3 text-ink-950">Welcome back</h2>
          <p class="mt-2 text-sm leading-relaxed text-mist-600">
            Clients sign in to request services and follow their requests. Staff sign in to the admin dashboard.
          </p>

          @if (verified) {
            <p class="nx-note nx-note--ok mt-4" role="status">Your email is confirmed. You can sign in now.</p>
          }
          @if (awaiting) {
            <div class="nx-note mt-4" role="status">
              <p>We sent a confirmation link to <strong class="break-all">{{ awaiting }}</strong>. Open it, then sign in.</p>
            </div>
          }
          @if (awaiting || unverified()) {
            <button type="button" class="nx-inline-link mt-3 text-sm" (click)="resend()" [disabled]="resending()">
              Send the confirmation email again
            </button>
          }

          @if (failure()) {
            <p class="nx-field-error mt-4" role="alert">
              <nx-icon name="info" [size]="13" />
              {{ failure() }}
            </p>
          }

          <form [formGroup]="form" (ngSubmit)="submit()" novalidate class="mt-6 space-y-4">
            <div>
              <label class="nx-label" for="login-email">Email address *</label>
              <input
                id="login-email"
                type="email"
                class="nx-field"
                formControlName="email"
                autocomplete="username"
                placeholder="you@company.com"
                [attr.aria-invalid]="invalid()"
              />
              @if (emailError()) {
                <p class="nx-field-error"><nx-icon name="info" [size]="13" /> {{ emailError() }}</p>
              }
            </div>

            <div>
              <label class="nx-label" for="login-password">Password *</label>
              <div class="relative">
                <input
                  id="login-password"
                  [type]="showPassword() ? 'text' : 'password'"
                  class="nx-field pr-14"
                  formControlName="password"
                  autocomplete="current-password"
                  placeholder="Enter your password"
                />
                <button
                  type="button"
                  class="absolute inset-y-0 right-2 my-auto inline-flex h-8 items-center rounded-md px-2 text-xs font-semibold text-mist-600 transition-colors hover:text-ink-950"
                  (click)="showPassword.set(!showPassword())"
                  [attr.aria-label]="showPassword() ? 'Hide password' : 'Show password'"
                >
                  {{ showPassword() ? 'Hide' : 'Show' }}
                </button>
              </div>
              @if (passwordError()) {
                <p class="nx-field-error"><nx-icon name="info" [size]="13" /> {{ passwordError() }}</p>
              }
            </div>

            <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2">
              <label class="flex cursor-pointer items-center gap-2.5 text-sm text-mist-600" for="login-remember">
                <input id="login-remember" type="checkbox" class="h-4 w-4 rounded border-mist-300 accent-brand-500" formControlName="remember" />
                <span>Keep me signed in on this device</span>
              </label>
              <a routerLink="/forgot-password" class="nx-inline-link text-sm">Forgot password?</a>
            </div>

            <button type="submit" nxButton="primary" class="w-full" [disabled]="submitting()">
              @if (submitting()) {
                <nx-icon name="loader" [size]="17" class="animate-spin" />
                Signing in…
              } @else {
                Sign in
                <nx-icon name="arrowRight" [size]="16" />
              }
            </button>
          </form>

          <div class="my-5 flex items-center gap-3" aria-hidden="true">
            <span class="h-px flex-1 bg-mist-200"></span>
            <span class="text-xs font-medium uppercase tracking-wider text-mist-500">or</span>
            <span class="h-px flex-1 bg-mist-200"></span>
          </div>

          <a [href]="ssoUrl" class="nx-sso">
            <img src="/images/logo-192.png" alt="" class="h-5 w-5 rounded object-contain" />
            Sign in with MbunieEduHub
          </a>
          <p class="mt-2 text-center text-xs leading-relaxed text-mist-600">
            For MbunieEduHub members, clients and administrators.
          </p>

          <p class="mt-6 text-center text-sm text-mist-600">
            New client?
            <a routerLink="/register" class="nx-inline-link">Create an account</a>
          </p>
          <p class="mt-3 text-center text-xs leading-relaxed text-mist-600">
            By signing in you agree to our
            <a routerLink="/terms" class="nx-inline-link">Terms of Service</a>
            and
            <a routerLink="/privacy" class="nx-inline-link">Privacy Policy</a>.
          </p>
    </nx-auth-shell>
  `,
})
export class LoginPage {
  private readonly fb = inject(FormBuilder);
  private readonly auth = inject(ClientAuthService);
  private readonly router = inject(Router);
  private readonly route = inject(ActivatedRoute);

  protected readonly form = this.fb.nonNullable.group({
    email: ['', [Validators.required, Validators.email]],
    password: ['', [Validators.required]],
    remember: [false],
  });
  protected readonly submitting = signal(false);
  protected readonly submitted = signal(false);
  protected readonly failure = signal('');
  protected readonly showPassword = signal(false);
  protected readonly ssoUrl = EDUHUB_SSO_URL;
  protected readonly verified = this.route.snapshot.queryParamMap.has('verified');
  protected readonly awaiting = this.route.snapshot.queryParamMap.get('confirm') ?? '';
  protected readonly unverified = signal(false);
  protected readonly resending = signal(false);

  constructor() {
    inject(Title).setTitle(`Sign in | ${BRAND.name}`);
  }

  protected invalid(): boolean {
    const c = this.form.controls.email;
    return c.invalid && (c.touched || c.dirty || this.submitted());
  }

  protected emailError(): string | null {
    const c = this.form.controls.email;
    if (!c.invalid || !(c.touched || c.dirty || this.submitted())) return null;
    return c.errors?.['required'] ? 'Enter your email address.' : 'Enter a valid email address.';
  }

  protected passwordError(): string | null {
    const c = this.form.controls.password;
    if (!c.invalid || !(c.touched || c.dirty || this.submitted())) return null;
    return 'Enter your password.';
  }

  protected resend(): void {
    const email = this.form.controls.email.value || this.awaiting;
    if (!email) return;
    this.resending.set(true);
    void this.auth
      .resendVerification(email)
      .then(({ message }) => void notify.success(message))
      .catch((error: unknown) => void notify.error(error instanceof Error ? error.message : 'Please try again.'))
      .finally(() => this.resending.set(false));
  }

  protected submit(): void {
    this.submitted.set(true);
    this.failure.set('');
    if (this.form.invalid || this.submitting()) {
      this.form.markAllAsTouched();
      return;
    }
    this.submitting.set(true);
    this.unverified.set(false);
    const { email, password, remember } = this.form.getRawValue();
    void this.auth
      .login(email, password, remember)
      .then((user) => {
        void notify.success(`Welcome back, ${user.name}.`);
        const next = this.route.snapshot.queryParamMap.get('next');
        const safeNext = next && next.startsWith('/') && !next.startsWith('//') && !next.startsWith('/admin/login') ? next : null;
        const destination = safeNext ?? (user.type === 'staff' ? '/admin' : '/portal');
        return this.router.navigateByUrl(destination);
      })
      .catch((error: unknown) => {
        if (error instanceof ApiRequestError) {
          const errors = error.data?.errors ?? {};
          this.unverified.set(!!errors['unverified']);
          const first = errors['unverified'] ?? errors['email'] ?? errors['password'];
          this.failure.set(Array.isArray(first) ? first[0] : first ?? error.data?.message ?? 'Sign in failed. Please try again.');
        } else {
          this.failure.set('Sign in failed. Please check your connection and try again.');
        }
        void notify.error(this.failure());
      })
      .finally(() => this.submitting.set(false));
  }
}
