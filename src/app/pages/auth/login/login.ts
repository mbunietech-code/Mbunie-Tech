import { ChangeDetectionStrategy, Component, inject, signal } from '@angular/core';
import { Title } from '@angular/platform-browser';
import { FormBuilder, ReactiveFormsModule, Validators } from '@angular/forms';
import { ActivatedRoute, Router, RouterLink } from '@angular/router';
import { ButtonDirective } from '../../../core/directives/button.directive';
import { ApiRequestError, ClientAuthService } from '../../../core/services/client-auth.service';
import { BRAND, EDUHUB_SSO_URL } from '../../../data/site.data';
import { NxIcon } from '../../../shared/components/nx-icon/nx-icon';
import { NxPageHero } from '../../../shared/components/page-hero/page-hero';

@Component({
  selector: 'nx-login-page',
  imports: [RouterLink, ReactiveFormsModule, ButtonDirective, NxIcon, NxPageHero],
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `
    <nx-page-hero title="Sign in" description="One account for clients and staff — enter your email and password to continue." />

    <section class="bg-mist-50 py-10 sm:py-14">
      <div class="nx-container">
        <div class="nx-card mx-auto max-w-md p-7 sm:p-8">
          <p class="nx-eyebrow nx-eyebrow--light">Account</p>
          <h2 class="nx-h3 mt-3 text-ink-950">Welcome back</h2>
          <p class="mt-2 text-sm leading-relaxed text-mist-600">
            Clients sign in to request services and follow their requests. Staff sign in to the admin dashboard.
          </p>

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

            <label class="flex cursor-pointer items-center gap-2.5 text-sm text-mist-600" for="login-remember">
              <input id="login-remember" type="checkbox" class="h-4 w-4 rounded border-mist-300 accent-brand-500" formControlName="remember" />
              <span>Keep me signed in on this device</span>
            </label>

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

          <a
            [href]="ssoUrl"
            class="inline-flex w-full items-center justify-center gap-2 rounded-lg border border-mist-200 bg-white px-4 py-2.5 text-sm font-semibold text-ink-950 shadow-sm transition hover:bg-mist-50"
          >
            <img src="/images/logo-192.png" alt="" class="h-5 w-5 rounded object-contain" />
            Sign in with MbunieEduHub
          </a>
          <p class="mt-2 text-center text-xs leading-relaxed text-mist-600">
            For MbunieEduHub members, clients and administrators.
          </p>

          <p class="mt-6 text-center text-sm text-mist-600">
            New client?
            <a routerLink="/register" class="font-semibold text-brand-700 underline decoration-brand-300 underline-offset-4 hover:text-ink-950">Create an account</a>
          </p>
          <p class="mt-3 text-center text-xs leading-relaxed text-mist-600">
            By signing in you agree to our
            <a routerLink="/terms" class="font-semibold text-brand-700 underline decoration-brand-300 underline-offset-4 hover:text-ink-950">Terms of Service</a>
            and
            <a routerLink="/privacy" class="font-semibold text-brand-700 underline decoration-brand-300 underline-offset-4 hover:text-ink-950">Privacy Policy</a>.
          </p>
        </div>
      </div>
    </section>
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

  protected submit(): void {
    this.submitted.set(true);
    this.failure.set('');
    if (this.form.invalid || this.submitting()) {
      this.form.markAllAsTouched();
      return;
    }
    this.submitting.set(true);
    const { email, password, remember } = this.form.getRawValue();
    void this.auth
      .login(email, password, remember)
      .then((user) => {
        const next = this.route.snapshot.queryParamMap.get('next');
        const safeNext = next && next.startsWith('/') && !next.startsWith('//') && !next.startsWith('/admin/login') ? next : null;
        const destination = safeNext ?? (user.type === 'staff' ? '/admin' : '/portal');
        return this.router.navigateByUrl(destination);
      })
      .catch((error: unknown) => {
        if (error instanceof ApiRequestError) {
          const errors = error.data?.errors ?? {};
          const first = errors['email'] ?? errors['password'];
          this.failure.set(Array.isArray(first) ? first[0] : first ?? error.data?.message ?? 'Sign in failed. Please try again.');
        } else {
          this.failure.set('Sign in failed. Please check your connection and try again.');
        }
      })
      .finally(() => this.submitting.set(false));
  }
}
