import { notify } from '../../core/alerts';
import { ChangeDetectionStrategy, Component, inject, signal } from '@angular/core';
import { AdminApi, errorText } from '../admin-api';
import { Session } from '../session';

@Component({
  selector: 'nx-admin-account',
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `
    <h1 class="adm-title">My account</h1>
    <p class="adm-sub">{{ session.user()?.name }} · {{ session.user()?.email }}</p>
    <form #form class="adm-card mt-5 max-w-md space-y-4 p-5" (submit)="$event.preventDefault(); save(form, current.value, next.value, again.value)">
      <h2 class="font-extrabold">Change password</h2>
      <p class="adm-sub !mt-0">Use at least 12 characters.</p>
      <div><label class="nx-label" for="current">Current password</label><input #current id="current" class="nx-field" type="password" autocomplete="current-password" required /></div>
      <div><label class="nx-label" for="next">New password</label><input #next id="next" class="nx-field" type="password" autocomplete="new-password" required /></div>
      <div><label class="nx-label" for="again">Repeat new password</label><input #again id="again" class="nx-field" type="password" autocomplete="new-password" required /></div>
      @if (notice()) { <p class="rounded-md border-l-4 bg-mist-50 p-3 text-sm font-bold" [class.border-brand-500]="ok()" [class.border-danger]="!ok()" role="status">{{ notice() }}</p> }
      <button class="nx-btn nx-btn--primary" type="submit">Update password</button>
    </form>
  `,
})
export class AccountPage {
  private readonly api = inject(AdminApi);
  protected readonly session = inject(Session);
  protected readonly notice = signal('');
  protected readonly ok = signal(false);

  protected async save(form: HTMLFormElement, current: string, password: string, repeat: string): Promise<void> {
    this.ok.set(false);
    if (!current || !password) { this.notice.set('Fill in all three fields.'); void notify.warning('Fill in all three fields.'); return; }
    if (password !== repeat) { this.notice.set('The new passwords do not match.'); void notify.warning('The new passwords do not match.'); return; }
    try {
      await this.api.password({ current_password: current, password, password_confirmation: repeat });
      form.reset();
      this.ok.set(true);
      this.notice.set('Password changed.');
      void notify.success('Your password has been changed.');
    } catch (error) { this.notice.set(errorText(error)); void notify.error(errorText(error)); }
  }
}
