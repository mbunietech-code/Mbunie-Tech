import { ChangeDetectionStrategy, Component, inject, signal } from '@angular/core';
import { AdminApi, errorText } from '../admin-api';
import { Session } from '../session';

@Component({
  selector: 'nx-admin-account',
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `
    <h1 class="font-display text-2xl font-extrabold">My account</h1>
    <p class="mt-1 text-sm text-mist-600">{{ session.user()?.email }}</p>
    <form #form class="mt-5 max-w-md space-y-4 rounded-lg bg-white p-5" (submit)="$event.preventDefault(); save(form, current.value, next.value, again.value)">
      <h2 class="font-bold">Change password</h2>
      <div><label class="nx-label" for="current">Current password</label><input #current id="current" class="nx-field" type="password" autocomplete="current-password" required /></div>
      <div><label class="nx-label" for="next">New password</label><input #next id="next" class="nx-field" type="password" autocomplete="new-password" required /></div>
      <div><label class="nx-label" for="again">Repeat new password</label><input #again id="again" class="nx-field" type="password" autocomplete="new-password" required /></div>
      @if (notice()) { <p class="text-sm font-bold" role="status">{{ notice() }}</p> }
      <button class="nx-btn nx-btn--primary" type="submit">Update password</button>
    </form>
  `,
})
export class AccountPage {
  private readonly api = inject(AdminApi);
  protected readonly session = inject(Session);
  protected readonly notice = signal('');

  protected async save(form: HTMLFormElement, current: string, password: string, repeat: string): Promise<void> {
    if (!current || !password) { this.notice.set('Fill in all three fields.'); return; }
    if (password !== repeat) { this.notice.set('The new passwords do not match.'); return; }
    try {
      await this.api.password({ current_password: current, password, password_confirmation: repeat });
      form.reset();
      this.notice.set('Password changed.');
    } catch (error) { this.notice.set(errorText(error)); }
  }
}
