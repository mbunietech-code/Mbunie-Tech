import { confirmAction, notify } from '../../core/alerts';
import { DatePipe } from '@angular/common';
import { ChangeDetectionStrategy, Component, inject, signal } from '@angular/core';
import { AdminApi, errorText, type Account, type Page, type Role } from '../admin-api';
import { Session } from '../session';

@Component({
  selector: 'nx-admin-users',
  imports: [DatePipe],
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `
    <h1 class="adm-title">Users</h1>
    <p class="adm-sub">People who can sign in to the system, and what they may do.</p>

    @if (session.can('users.manage')) {
      <form class="adm-card mt-5 p-4" (submit)="$event.preventDefault(); invite(name, email)">
        <h2 class="adm-section-title">Invite a person</h2>
        <div class="mt-3 grid gap-3 sm:grid-cols-[1fr_1fr_auto]">
          <input #name class="nx-field" placeholder="Full name" aria-label="Full name" required />
          <input #email class="nx-field" type="email" placeholder="Email address" aria-label="Email" required />
          <button class="nx-btn nx-btn--sm nx-btn--primary" type="submit">Invite user</button>
        </div>
      </form>
    }
    @if (link()) {
      <div class="mt-4 rounded-lg border border-brand-500 bg-brand-50 p-4 text-sm" role="status">
        <p class="font-extrabold">One-time invitation link. Send it privately.</p>
        <div class="mt-2 flex flex-wrap items-center gap-2">
          <code class="min-w-0 flex-1 break-all rounded bg-white p-2 text-xs">{{ link() }}</code>
          <button type="button" class="nx-btn nx-btn--sm nx-btn--ghost-light" (click)="copy()">{{ copied() ? 'Copied' : 'Copy' }}</button>
        </div>
      </div>
    }

    <form class="mt-5" (submit)="$event.preventDefault(); load(1)" role="search">
      <input class="nx-field sm:!w-80" type="search" placeholder="Search users…" aria-label="Search users" (input)="q = $any($event.target).value" />
    </form>
    @if (notice()) { <p class="adm-toast" [class.adm-toast--error]="noticeError()" role="status">{{ notice() }}</p> }

    @if (page(); as p) {
      <ul class="mt-4 space-y-3">
        @for (u of p.data; track u.id) {
          <li class="adm-card p-4 text-sm">
            <div class="flex flex-wrap items-center gap-3">
              <span class="adm-avatar">{{ u.name[0] }}</span>
              <div class="min-w-0 flex-1">
                <p class="flex flex-wrap items-center gap-2"><strong class="text-base">{{ u.name }}</strong> <span class="adm-badge adm-badge--{{ u.status }}">{{ u.status }}</span>@if (u.id === session.user()?.id) { <span class="text-xs text-mist-600">(you)</span> }</p>
                <p class="truncate text-mist-600">{{ u.email }} · @if (u.lastLoginAt) { last sign-in {{ u.lastLoginAt | date: 'd MMM y' }} } @else { never signed in }</p>
              </div>
              @if (session.can('users.manage') && u.id !== session.user()?.id) {
                <div class="flex flex-wrap gap-1">
                  @if (u.status === 'invited') { <button type="button" class="adm-linkbtn" (click)="reinvite(u.id)">New invitation link</button> }
                  @if (u.status === 'suspended') { <button type="button" class="adm-linkbtn" (click)="status(u, 'active')">Reactivate</button> }
                  @else { <button type="button" class="adm-linkbtn adm-linkbtn--danger" (click)="status(u, 'suspended')">Suspend</button> }
                </div>
              }
            </div>
            <div class="mt-3 border-t border-mist-200 pt-3">
              @if (session.can('roles.manage') && u.id !== session.user()?.id) {
                <p class="adm-section-title mb-2">Roles</p>
                <div class="flex flex-wrap gap-2">
                  @for (role of roles(); track role.id) {
                    <label class="flex cursor-pointer items-center gap-2 rounded-full border px-3 py-1.5 text-xs font-bold transition-colors"
                           [class.border-brand-600]="has(u, role.id)" [class.bg-brand-50]="has(u, role.id)" [class.border-mist-200]="!has(u, role.id)">
                      <input type="checkbox" class="h-3.5 w-3.5 accent-brand-600" [checked]="has(u, role.id)" (change)="toggle(u, role.id, $any($event.target).checked)" /> {{ role.name }}
                    </label>
                  }
                </div>
              } @else { <p class="text-mist-600"><span class="adm-section-title mr-2">Roles</span>{{ roleNames(u) }}</p> }
            </div>
          </li>
        } @empty { <li class="adm-card p-8 text-center text-mist-600">No users match.</li> }
      </ul>
      @if (p.meta.lastPage > 1) {
        <div class="mt-5 flex items-center justify-center gap-3 text-sm">
          <button type="button" class="nx-btn nx-btn--sm nx-btn--ghost-light disabled:opacity-40" [disabled]="p.meta.currentPage <= 1" (click)="load(p.meta.currentPage - 1)">Previous</button>
          Page {{ p.meta.currentPage }} of {{ p.meta.lastPage }}
          <button type="button" class="nx-btn nx-btn--sm nx-btn--ghost-light disabled:opacity-40" [disabled]="p.meta.currentPage >= p.meta.lastPage" (click)="load(p.meta.currentPage + 1)">Next</button>
        </div>
      }
    } @else if (!notice()) {
      <div class="mt-5 space-y-3" role="status" aria-label="Loading">@for (n of [1, 2, 3]; track n) { <div class="adm-skeleton h-28"></div> }</div>
    }
  `,
})
export class UsersPage {
  private readonly api = inject(AdminApi);
  protected readonly session = inject(Session);
  protected readonly page = signal<Page<Account> | null>(null);
  protected readonly roles = signal<Role[]>([]);
  protected readonly notice = signal('');
  protected readonly noticeError = signal(false);
  protected readonly copied = signal(false);
  private timer: ReturnType<typeof setTimeout> | undefined;
  protected readonly link = signal('');
  protected q = '';
  private current = 1;

  constructor() {
    void this.load(1);
    if (this.session.can('roles.manage')) this.api.roles().then((r) => this.roles.set(r.data), (e) => this.say(errorText(e), true));
  }

  private say(text: string, error = false): void {
    clearTimeout(this.timer);
    this.notice.set(text);
    this.noticeError.set(error);
    if (text && !error) this.timer = setTimeout(() => this.notice.set(''), 3500);
  }

  protected async copy(): Promise<void> {
    try { await navigator.clipboard.writeText(this.link()); void notify.success('Invitation link copied.'); this.copied.set(true); setTimeout(() => this.copied.set(false), 2000); }
    catch { void notify.error('Copy failed. Select the link and copy it manually.'); }
  }

  protected has(user: Account, id: number): boolean { return user.roles.some((r) => r.id === id); }
  protected roleNames(user: Account): string { return user.roles.map((r) => r.name).join(', ') || 'none'; }

  protected async load(page: number): Promise<void> {
    try { this.page.set(await this.api.users({ q: this.q, page })); this.current = page; }
    catch (error) { this.say(errorText(error), true); }
  }

  /** Runs a change, then re-reads the list so the screen always shows what the server holds. */
  private async run(action: () => Promise<unknown>, done: string): Promise<boolean> {
    this.say('');
    try { await action(); void notify.success(done); return true; }
    catch (error) { void notify.error(errorText(error)); return false; }
    finally { await this.load(this.current); }
  }

  protected async invite(name: HTMLInputElement, email: HTMLInputElement): Promise<void> {
    if (!name.value.trim() || !email.checkValidity() || !email.value) { void notify.warning('Enter a name and a valid email.'); return; }
    this.link.set('');
    if (await this.run(async () => this.link.set((await this.api.invite(name.value.trim(), email.value)).inviteLink), `Invitation created for ${email.value}. Copy the link and send it to them.`)) {
      name.value = email.value = '';
    }
  }
  protected reinvite(id: number) { return this.run(async () => this.link.set((await this.api.reinvite(id)).inviteLink), 'New invitation link created. Copy it and send it to the person.'); }
  protected async status(user: Account, status: 'active' | 'suspended'): Promise<void> {
    if (status === 'suspended' && !(await confirmAction({ title: `Suspend ${user.name}?`, text: 'They are signed out immediately.', confirmText: 'Suspend', danger: true }))) return;
    await this.run(() => this.api.setStatus(user.id, status), `${user.name} has been ${status === 'suspended' ? 'suspended' : 'reactivated'}.`);
  }
  protected toggle(user: Account, id: number, on: boolean) {
    const ids = user.roles.map((r) => r.id).filter((r) => r !== id);
    void this.run(() => this.api.setRoles(user.id, on ? [...ids, id] : ids), `Roles updated for ${user.name}.`);
  }
}
