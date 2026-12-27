import { ChangeDetectionStrategy, Component, inject, signal } from '@angular/core';
import { FormBuilder, ReactiveFormsModule, Validators } from '@angular/forms';
import { ActivatedRoute, Router, RouterLink } from '@angular/router';
import { notify } from '../../../core/alerts';
import { ButtonDirective } from '../../../core/directives/button.directive';
import { ApiRequestError, ClientAuthService } from '../../../core/services/client-auth.service';
import { NxAuthShell } from '../../../shared/components/auth-shell/auth-shell';

@Component({
  selector: 'nx-reset-password-page',
  imports: [RouterLink, ReactiveFormsModule, ButtonDirective, NxAuthShell],
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `
    <nx-auth-shell title="New password" description="Choose a password you do not use anywhere else.">
      <h2 class="nx-h3 text-ink-950">Choose a new password</h2>
      <form [formGroup]="form" (ngSubmit)="submit()" novalidate class="mt-6 space-y-4">
        <div>
          <label class="nx-label" for="reset-password">New password *</label>
          <input id="reset-password" type="password" class="nx-field" formControlName="password" autocomplete="new-password" />
          <p class="mt-1.5 text-xs text-mist-600">At least 10 characters, including letters and numbers.</p>
        </div>
        <div>
          <label class="nx-label" for="reset-confirm">Confirm password *</label>
          <input id="reset-confirm" type="password" class="nx-field" formControlName="confirm" autocomplete="new-password" />
        </div>
        @if (failure()) { <p class="nx-field-error" role="alert">{{ failure() }}</p> }
        <button type="submit" nxButton="primary" class="w-full" [disabled]="submitting()">
          {{ submitting() ? 'Saving…' : 'Save new password' }}
        </button>
      </form>
      <p class="mt-6 text-center text-sm text-mist-600"><a routerLink="/forgot-password" class="nx-inline-link">Ask for a new link</a></p>
    </nx-auth-shell>
  `,
})
export class ResetPasswordPage {
  private readonly auth = inject(ClientAuthService);
  private readonly router = inject(Router);
  private readonly route = inject(ActivatedRoute);
  protected readonly form = inject(FormBuilder).nonNullable.group({
    password: ['', [Validators.required, Validators.minLength(10)]],
    confirm: ['', Validators.required],
  });
  protected readonly submitting = signal(false);
  protected readonly failure = signal('');

  protected submit(): void {
    if (this.submitting()) return;
    this.failure.set('');
    const { password, confirm } = this.form.getRawValue();
    if (this.form.invalid) {
      this.failure.set('Use at least 10 characters, including letters and numbers.');
      return;
    }
    if (password !== confirm) {
      this.failure.set('Passwords do not match.');
      return;
    }
    this.submitting.set(true);
    void this.auth
      .resetPassword({
        token: this.route.snapshot.paramMap.get('token') ?? '',
        email: this.route.snapshot.queryParamMap.get('email') ?? '',
        password,
        password_confirmation: confirm,
      })
      .then(({ message }) => {
        void notify.success(message);
        return this.router.navigateByUrl('/login');
      })
      .catch((error: unknown) => {
        const errors = error instanceof ApiRequestError ? error.data?.errors : undefined;
        const first = errors?.['password'] ?? errors?.['email'];
        this.failure.set((Array.isArray(first) ? first[0] : first) ?? (error instanceof Error ? error.message : 'Please try again.'));
      })
      .finally(() => this.submitting.set(false));
  }
}
