import { DatePipe } from '@angular/common';
import { ChangeDetectionStrategy, Component, inject, signal } from '@angular/core';
import { AdminApi, errorText, type Account, type Page, type Role } from '../admin-api';
import { Session } from '../session';

@Component({
  selector: 'nx-admin-users',
  imports: [DatePipe],
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `
    <h1 class="font-display text-2xl font-extrabold">Users</h1>
    @if (session.can('users.manage')) {
      <form class="mt-4 flex flex-wrap gap-3 rounded-lg bg-white p-4" (submit)="$event.preventDefault(); invite(name, email)">
        <input #name class="nx-field !w-56" placeholder="Full name" aria-label="Full name" required />
        <input #email class="nx-field !w-64" type="email" placeholder="Email" aria-label="Email" required />
        <button class="nx-btn nx-btn--sm nx-btn--primary" type="submit">Invite user</button>
      </form>
    }
    @if (link()) {
      <p class="mt-3 rounded border border-brand-600 bg-white p-3 text-sm break-all" role="status"><strong>One-time invitation link, send it privately:</strong> {{ link() }}</p>
    }
    <form class="mt-4 flex gap-3" (submit)="$event.preventDefault(); load(1)">
      <input class="nx-field !w-64" type="search" placeholder="Search users" aria-label="Search users" (input)="q = $any($event.target).value" />
      <button class="nx-btn nx-btn--sm nx-btn--ghost-light" type="submit">Search</button>
    </form>
    @if (notice()) { <p class="mt-3 text-sm font-bold" role="status">{{ notice() }}</p> }
    @if (page(); as p) {
      <ul class="mt-4 space-y-3">
        @for (u of p.data; track u) {
          <li class="rounded-lg bg-white p-4 text-sm">
            <div class="flex flex-wrap items-center justify-between gap-3">
              <div>
                <strong class="text-base">{{ u.name }}</strong> <span class="rounded bg-brand-100 px-2 py-0.5 font-bold">{{ u.status }}</span>
                <p class="text-mist-600">{{ u.email }} · @if (u.lastLoginAt) { last sign-in {{ u.lastLoginAt | date: 'd MMM y' }} } @else { never signed in }</p>
              </div>
              @if (session.can('users.manage') && u.id !== session.user()?.id) {
                <div class="flex gap-4 font-bold">
                  @if (u.status === 'invited') { <button type="button" class="text-brand-700" (click)="reinvite(u.id)">New invitation link</button> }
                  @if (u.status === 'suspended') { <button type="button" class="text-brand-700" (click)="status(u, 'active')">Reactivate</button> }
                  @else { <button type="button" class="text-danger" (click)="status(u, 'suspended')">Suspend</button> }
                </div>
              }
            </div>
            <div class="mt-3 flex flex-wrap gap-x-5 gap-y-2">
              @if (session.can('roles.manage') && u.id !== session.user()?.id) {
                @for (role of roles(); track role.id) {
                  <label class="flex items-center gap-2"><input type="checkbox" class="h-4 w-4 accent-brand-600" [checked]="has(u, role.id)" (change)="toggle(u, role.id, $any($event.target).checked)" /> {{ role.name }}</label>
                }
              } @else { <span class="text-mist-600">Roles: {{ roleNames(u) }}</span> }
            </div>
          </li>
        } @empty { <li class="rounded-lg bg-white p-4 text-mist-600">No users match.</li> }
      </ul>
      @if (p.meta.lastPage > 1) {
        <div class="mt-4 flex items-center gap-3 text-sm">
          <button type="button" class="nx-btn nx-btn--sm nx-btn--ghost-light disabled:opacity-40" [disabled]="p.meta.currentPage <= 1" (click)="load(p.meta.currentPage - 1)">Previous</button>
          Page {{ p.meta.currentPage }} of {{ p.meta.lastPage }}
          <button type="button" class="nx-btn nx-btn--sm nx-btn--ghost-light disabled:opacity-40" [disabled]="p.meta.currentPage >= p.meta.lastPage" (click)="load(p.meta.currentPage + 1)">Next</button>
        </div>
      }
    }
  `,
})
export class UsersPage {
  private readonly api = inject(AdminApi);
  protected readonly session = inject(Session);
  protected readonly page = signal<Page<Account> | null>(null);
  protected readonly roles = signal<Role[]>([]);
  protected readonly notice = signal('');
  protected readonly link = signal('');
  protected q = '';
  private current = 1;

  constructor() {
    void this.load(1);
    if (this.session.can('roles.manage')) this.api.roles().then((r) => this.roles.set(r.data), (e) => this.notice.set(errorText(e)));
  }

  protected has(user: Account, id: number): boolean { return user.roles.some((r) => r.id === id); }
  protected roleNames(user: Account): string { return user.roles.map((r) => r.name).join(', ') || 'none'; }

  protected async load(page: number): Promise<void> {
    try { this.page.set(await this.api.users({ q: this.q, page })); this.current = page; }
    catch (error) { this.notice.set(errorText(error)); }
  }

  /** Runs a change, then re-reads the list so the screen always shows what the server holds. */
  private async run(action: () => Promise<unknown>, done: string): Promise<boolean> {
    this.notice.set('');
    try { await action(); this.notice.set(done); return true; }
    catch (error) { this.notice.set(errorText(error)); return false; }
    finally { await this.load(this.current); }
  }

  protected async invite(name: HTMLInputElement, email: HTMLInputElement): Promise<void> {
    if (!name.value.trim() || !email.checkValidity() || !email.value) { this.notice.set('Enter a name and a valid email.'); return; }
    this.link.set('');
    if (await this.run(async () => this.link.set((await this.api.invite(name.value.trim(), email.value)).inviteLink), 'Invitation created.')) {
      name.value = email.value = '';
    }
  }
  protected reinvite(id: number) { return this.run(async () => this.link.set((await this.api.reinvite(id)).inviteLink), 'New link created.'); }
  protected status(user: Account, status: 'active' | 'suspended') {
    if (status === 'suspended' && !confirm(`Suspend ${user.name}? They are signed out immediately.`)) return;
    void this.run(() => this.api.setStatus(user.id, status), 'Account updated.');
  }
  protected toggle(user: Account, id: number, on: boolean) {
    const ids = user.roles.map((r) => r.id).filter((r) => r !== id);
    void this.run(() => this.api.setRoles(user.id, on ? [...ids, id] : ids), 'Roles updated.');
  }
}
