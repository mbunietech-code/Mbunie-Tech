import { ChangeDetectionStrategy, Component, inject, signal } from '@angular/core';
import { FormBuilder, ReactiveFormsModule, Validators } from '@angular/forms';
import { RouterLink } from '@angular/router';
import { ButtonDirective } from '../../../core/directives/button.directive';
import { ClientAuthService } from '../../../core/services/client-auth.service';
import { NxAuthShell } from '../../../shared/components/auth-shell/auth-shell';

@Component({
  selector: 'nx-forgot-password-page',
  imports: [RouterLink, ReactiveFormsModule, ButtonDirective, NxAuthShell],
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `
    <nx-auth-shell
      title="Forgot password"
      description="Enter the email of your account and we will send you a link to choose a new password."
      [points]="['The link works once', 'It expires after one hour', 'Check your spam folder if it does not arrive']"
    >
      <h2 class="nx-h3 text-ink-950">Reset your password</h2>
      @if (sent()) {
        <p class="nx-note nx-note--ok mt-5" role="status">{{ sent() }}</p>
      } @else {
        <form [formGroup]="form" (ngSubmit)="submit()" novalidate class="mt-6 space-y-4">
          <div>
            <label class="nx-label" for="forgot-email">Email address *</label>
            <input id="forgot-email" type="email" class="nx-field" formControlName="email" autocomplete="email" placeholder="you@company.com" />
          </div>
          @if (failure()) { <p class="nx-field-error" role="alert">{{ failure() }}</p> }
          <button type="submit" nxButton="primary" class="w-full" [disabled]="submitting()">
            {{ submitting() ? 'Sending…' : 'Send reset link' }}
          </button>
        </form>
      }
      <p class="mt-6 text-center text-sm text-mist-600"><a routerLink="/login" class="nx-inline-link">Back to sign in</a></p>
    </nx-auth-shell>
  `,
})
export class ForgotPasswordPage {
  private readonly auth = inject(ClientAuthService);
  protected readonly form = inject(FormBuilder).nonNullable.group({ email: ['', [Validators.required, Validators.email]] });
  protected readonly submitting = signal(false);
  protected readonly sent = signal('');
  protected readonly failure = signal('');

  protected submit(): void {
    if (this.submitting()) return;
    this.failure.set('');
    if (this.form.invalid) {
      this.failure.set('Enter a valid email address.');
      return;
    }
    this.submitting.set(true);
    void this.auth
      .forgotPassword(this.form.getRawValue().email)
      .then(({ message }) => this.sent.set(message))
      .catch((error: unknown) => this.failure.set(error instanceof Error ? error.message : 'Please try again.'))
      .finally(() => this.submitting.set(false));
  }
}
