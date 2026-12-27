import { notify } from '../../../core/alerts';
import { ChangeDetectionStrategy, Component, inject, signal } from '@angular/core';
import { Title } from '@angular/platform-browser';
import { AbstractControl, FormBuilder, ReactiveFormsModule, ValidationErrors, Validators } from '@angular/forms';
import { Router, RouterLink } from '@angular/router';
import { ButtonDirective } from '../../../core/directives/button.directive';
import { ApiRequestError, ClientAuthService } from '../../../core/services/client-auth.service';
import { BRAND, CONTACT_INFO } from '../../../data/site.data';
import { NxIcon } from '../../../shared/components/nx-icon/nx-icon';
import { NxAuthShell } from '../../../shared/components/auth-shell/auth-shell';

function passwordsMatch(control: AbstractControl): ValidationErrors | null {
  const password = control.get('password')?.value;
  const confirm = control.get('confirmPassword')?.value;
  return password && confirm && password !== confirm ? { mismatch: true } : null;
}

@Component({
  selector: 'nx-register-page',
  imports: [RouterLink, ReactiveFormsModule, ButtonDirective, NxIcon, NxAuthShell],
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `
    <nx-auth-shell
      title="Create a client account"
      description="Register once to request services and follow every request in your client portal."
      [points]="['Send service requests in a few minutes', 'Track the status of each request', 'Keep your contact details in one place']"
    >
          <p class="nx-eyebrow nx-eyebrow--light">Client registration</p>
          <h2 class="nx-h3 mt-3 text-ink-950">Your MbunieTech account</h2>
          <p class="mt-2 text-sm leading-relaxed text-mist-600">
            Already have an account?
            <a routerLink="/login" class="nx-inline-link">Sign in</a>.
          </p>

          @if (failure()) {
            <p class="nx-field-error mt-4" role="alert">
              <nx-icon name="info" [size]="13" />
              {{ failure() }}
            </p>
          }

          <form [formGroup]="form" (ngSubmit)="submit()" novalidate class="mt-6 space-y-4">
            <div class="hidden" aria-hidden="true">
              <label>Website <input id="register-website" type="text" tabindex="-1" autocomplete="off" /></label>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
              <div>
                <label class="nx-label" for="reg-name">Full name *</label>
                <input id="reg-name" type="text" class="nx-field" formControlName="name" autocomplete="name" placeholder="Jordan Lee" />
                @if (error('name')) { <p class="nx-field-error"><nx-icon name="info" [size]="13" /> {{ error('name') }}</p> }
              </div>
              <div>
                <label class="nx-label" for="reg-company">Company (optional)</label>
                <input id="reg-company" type="text" class="nx-field" formControlName="company" autocomplete="organization" placeholder="Company name" />
                @if (error('company')) { <p class="nx-field-error"><nx-icon name="info" [size]="13" /> {{ error('company') }}</p> }
              </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
              <div>
                <label class="nx-label" for="reg-email">Email address *</label>
                <input id="reg-email" type="email" class="nx-field" formControlName="email" autocomplete="email" placeholder="you@company.com" />
                @if (error('email')) { <p class="nx-field-error"><nx-icon name="info" [size]="13" /> {{ error('email') }}</p> }
              </div>
              <div>
                <label class="nx-label" for="reg-phone">Phone (optional)</label>
                <input id="reg-phone" type="tel" class="nx-field" formControlName="phone" autocomplete="tel" placeholder="+255 700 000 000" />
                @if (error('phone')) { <p class="nx-field-error"><nx-icon name="info" [size]="13" /> {{ error('phone') }}</p> }
              </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
              <div>
                <label class="nx-label" for="reg-password">Password *</label>
                <input id="reg-password" [type]="showPassword() ? 'text' : 'password'" class="nx-field" formControlName="password" autocomplete="new-password" placeholder="At least 10 characters" />
                @if (error('password')) { <p class="nx-field-error"><nx-icon name="info" [size]="13" /> {{ error('password') }}</p> }
                <p class="mt-1.5 text-xs text-mist-600">At least 10 characters, including letters and numbers.</p>
              </div>
              <div>
                <label class="nx-label" for="reg-confirm">Confirm password *</label>
                <input id="reg-confirm" [type]="showPassword() ? 'text' : 'password'" class="nx-field" formControlName="confirmPassword" autocomplete="new-password" placeholder="Repeat your password" />
                @if (error('confirmPassword')) { <p class="nx-field-error"><nx-icon name="info" [size]="13" /> {{ error('confirmPassword') }}</p> }
              </div>
            </div>

            <button type="button" class="nx-inline-link text-xs" (click)="showPassword.set(!showPassword())">
              {{ showPassword() ? 'Hide passwords' : 'Show passwords' }}
            </button>

            <div>
              <label class="flex cursor-pointer items-start gap-2.5 text-sm leading-relaxed text-mist-600" for="reg-consent">
                <input id="reg-consent" type="checkbox" class="mt-0.5 h-4 w-4 shrink-0 rounded border-mist-300 accent-brand-500" formControlName="consent" />
                <span>
                  I agree to the
                  <a routerLink="/terms" target="_blank" rel="noopener" class="nx-inline-link">Terms of Service</a>
                  and
                  <a routerLink="/privacy" target="_blank" rel="noopener" class="nx-inline-link">Privacy Policy</a>,
                  and I agree that MbunieTech may store my details and contact me about my account and service requests. *
                </span>
              </label>
              @if (error('consent')) { <p class="nx-field-error"><nx-icon name="info" [size]="13" /> {{ error('consent') }}</p> }
            </div>

            <button type="submit" nxButton="primary" class="w-full" [disabled]="submitting()">
              @if (submitting()) {
                <nx-icon name="loader" [size]="17" class="animate-spin" />
                Creating account…
              } @else {
                Create account
                <nx-icon name="arrowRight" [size]="16" />
              }
            </button>
            <p class="text-center text-xs leading-relaxed text-mist-600">
              Need help? Email
              <a [href]="'mailto:' + contact.email" class="nx-inline-link">{{ contact.email }}</a>.
            </p>
          </form>
    </nx-auth-shell>
  `,
})
export class RegisterPage {
  private readonly fb = inject(FormBuilder);
  private readonly auth = inject(ClientAuthService);
  private readonly router = inject(Router);
  protected readonly contact = CONTACT_INFO;

  protected readonly form = this.fb.nonNullable.group(
    {
      name: ['', [Validators.required, Validators.minLength(2), Validators.maxLength(120)]],
      company: ['', [Validators.maxLength(160)]],
      email: ['', [Validators.required, Validators.email, Validators.maxLength(190)]],
      phone: ['', [Validators.maxLength(40)]],
      password: ['', [Validators.required, Validators.minLength(10), Validators.maxLength(200)]],
      confirmPassword: ['', [Validators.required]],
      consent: [false, Validators.requiredTrue],
    },
    { validators: passwordsMatch },
  );

  protected readonly submitting = signal(false);
  protected readonly submitted = signal(false);
  protected readonly failure = signal('');
  protected readonly showPassword = signal(false);
  protected readonly serverErrors = signal<Record<string, string>>({});

  constructor() {
    inject(Title).setTitle(`Create account | ${BRAND.name}`);
  }

  protected error(field: 'name' | 'company' | 'email' | 'phone' | 'password' | 'confirmPassword' | 'consent'): string | null {
    const server = this.serverErrors()[field];
    if (server) return server;
    const control = this.form.controls[field];
    const touched = control.touched || control.dirty || this.submitted();
    if (!touched) return null;
    if (field === 'confirmPassword' && (control.invalid || this.form.errors?.['mismatch'])) {
      return control.invalid ? 'Repeat your password.' : 'Passwords do not match.';
    }
    if (control.valid) return null;
    const errors = control.errors ?? {};
    if (errors['required']) return field === 'consent' ? 'Please accept the Terms of Service and Privacy Policy to continue.' : 'This field is required.';
    if (errors['email']) return 'Enter a valid email address.';
    if (errors['minlength']) return field === 'password' ? 'Use at least 10 characters.' : 'That is too short.';
    if (errors['maxlength']) return 'That is too long.';
    return 'Please check this field.';
  }

  protected submit(): void {
    this.submitted.set(true);
    this.failure.set('');
    this.serverErrors.set({});
    if (this.form.invalid || this.submitting()) {
      this.form.markAllAsTouched();
      return;
    }

    const value = this.form.getRawValue();
    const website = document.querySelector<HTMLInputElement>('#register-website')?.value ?? '';
    this.submitting.set(true);
    void this.auth
      .register({
        name: value.name,
        company: value.company,
        email: value.email,
        phone: value.phone,
        password: value.password,
        password_confirmation: value.confirmPassword,
        consent: value.consent ? '1' : '0',
        website,
      })
      .then((result) => {
        if (result.verify) {
          return this.router.navigate(['/login'], { queryParams: { confirm: value.email } });
        }
        void notify.success(`Account created. Welcome, ${value.name}.`);
        return this.router.navigateByUrl(result.redirect || '/portal');
      })
      .catch((error: unknown) => {
        if (error instanceof ApiRequestError) {
          const errors = error.data?.errors ?? {};
          const mapped: Record<string, string> = {};
          for (const [key, raw] of Object.entries(errors)) {
            const message = Array.isArray(raw) ? raw[0] : String(raw);
            const field = key === 'password_confirmation' ? 'confirmPassword' : key;
            mapped[field] = message;
          }
          this.serverErrors.set(mapped);
          if (!Object.keys(mapped).length) this.failure.set(error.data?.message ?? 'Account could not be created. Please try again.');
        } else {
          this.failure.set('Account could not be created. Please check your connection and try again.');
        }
        void notify.error(this.failure() || Object.values(this.serverErrors())[0] || 'Account could not be created.');
      })
      .finally(() => this.submitting.set(false));
  }
}
