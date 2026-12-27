import { confirmAction, notify } from '../core/alerts';
import { ChangeDetectionStrategy, Component, DestroyRef, computed, effect, inject, signal, untracked } from '@angular/core';
import { toSignal } from '@angular/core/rxjs-interop';
import { Meta } from '@angular/platform-browser';
import { NavigationEnd, Router, RouterLink, RouterLinkActive, RouterOutlet } from '@angular/router';
import { filter, map } from 'rxjs';
import { BRAND } from '../data/site.data';
import { NxIcon } from '../shared/components/nx-icon/nx-icon';
import type { IconName } from '../core/icons';
import { AdminApi, type Schema } from './admin-api';
import { Session } from './session';

@Component({
  selector: 'nx-admin-layout',
  imports: [RouterLink, RouterLinkActive, RouterOutlet, NxIcon],
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `
    <div class="adm-root min-h-screen bg-mist-50 text-ink-950 lg:grid lg:grid-cols-[16.5rem_1fr]">
      <header class="sticky top-0 z-30 flex items-center justify-between bg-ink-950 px-4 py-2 text-white shadow lg:hidden">
        <strong class="font-display">{{ brand }} <span class="text-brand-400">Admin</span></strong>
        <button type="button" class="flex h-11 w-11 items-center justify-center rounded hover:bg-white/10" (click)="open.set(!open())" [attr.aria-expanded]="open()" aria-controls="admin-menu" aria-label="Menu">
          <nx-icon [name]="open() ? 'x' : 'menu'" [size]="22" />
        </button>
      </header>
      @if (open()) { <div class="fixed inset-0 z-30 bg-ink-950/60 lg:hidden" (click)="open.set(false)" aria-hidden="true"></div> }

      <aside id="admin-menu"
             class="fixed inset-y-0 left-0 z-40 flex w-72 max-w-[85vw] flex-col bg-ink-950 text-mist-300 transition-transform duration-300 lg:sticky lg:top-0 lg:z-auto lg:h-screen lg:w-auto lg:max-w-none lg:translate-x-0"
             [class.-translate-x-full]="!open()">
        <p class="px-5 py-5 font-display text-lg font-extrabold text-white">{{ brand }} <span class="text-brand-400">Admin</span></p>
        <nav class="flex-1 space-y-0.5 overflow-y-auto px-3 pb-4" aria-label="Admin" (click)="onNavigate($event)">
          @for (link of main; track link.path) {
            @if (!link.permission || session.can(link.permission)) {
              <a [routerLink]="link.path" routerLinkActive="!bg-brand-400 !text-ink-950" [routerLinkActiveOptions]="{ exact: link.path === '/admin' }"
                 class="flex min-h-11 items-center gap-3 rounded-md px-3 text-sm font-bold transition-colors hover:bg-white/10 hover:text-white">
                <nx-icon [name]="link.icon" [size]="17" /> {{ link.label }}
              </a>
            }
          }
          @if (session.can('website.manage')) {
            <p class="px-3 pb-1 pt-6 text-[0.68rem] font-extrabold uppercase tracking-[0.14em] text-mist-500">Website content</p>
            @if (schema(); as s) {
              @for (group of groups(s); track group[0]) {
                <div>
                  <button type="button" class="flex min-h-10 w-full items-center justify-between rounded-md px-3 text-left text-sm font-bold text-mist-200 transition-colors hover:bg-white/10 hover:text-white"
                          [attr.aria-expanded]="isOpen(group[0])" (click)="toggle(group[0])">
                    {{ group[0] }}
                    <nx-icon [name]="isOpen(group[0]) ? 'chevronDown' : 'chevronRight'" [size]="15" />
                  </button>
                  @if (isOpen(group[0])) {
                    <div class="ml-4 mt-0.5 space-y-0.5 border-l border-white/10 pl-2">
                      @for (key of group[1]; track key) {
                        <a [routerLink]="['/admin/content', key]" routerLinkActive="!bg-brand-400 !font-bold !text-ink-950"
                           class="block rounded-md px-3 py-1.5 text-[0.82rem] transition-colors hover:bg-white/10 hover:text-white">{{ s.sections[key].label }}</a>
                      }
                    </div>
                  }
                </div>
              }
            } @else if (!failed()) {
              <div class="space-y-2 px-3 pt-1" aria-hidden="true">
                @for (n of [1, 2, 3, 4, 5]; track n) { <div class="h-5 animate-pulse rounded bg-white/10"></div> }
              </div>
            }
          }
        </nav>
        <div class="border-t border-white/10 p-3">
          <div class="flex items-center gap-3 px-2 pb-3">
            <span class="adm-avatar !h-9 !w-9 !text-xs">{{ initials() }}</span>
            <span class="min-w-0">
              <span class="block truncate text-sm font-bold text-white">{{ session.user()?.name }}</span>
              <span class="block truncate text-xs text-mist-400">{{ session.user()?.email }}</span>
            </span>
          </div>
          <div class="grid grid-cols-3 gap-1 text-center text-xs font-bold">
            <a routerLink="/admin/account" routerLinkActive="!bg-white/15 !text-white" (click)="open.set(false)" class="rounded-md px-2 py-2.5 hover:bg-white/10 hover:text-white">Account</a>
            <a href="/" target="_blank" rel="noopener" class="rounded-md px-2 py-2.5 hover:bg-white/10 hover:text-white">Website ↗</a>
            <button type="button" class="rounded-md px-2 py-2.5 hover:bg-white/10 hover:text-white" (click)="logout()">Sign out</button>
          </div>
        </div>
      </aside>

      <main class="min-w-0 px-4 py-6 sm:px-8 lg:px-10 lg:py-8">
        <div class="mx-auto max-w-5xl">
          @if (failed()) { <p class="mb-4 rounded-md border border-danger bg-white p-3 text-sm text-danger" role="alert">The content menu could not be loaded. Reload to try again.</p> }
          <router-outlet />
        </div>
      </main>
    </div>
  `,
})
export class AdminLayout {
  protected readonly session = inject(Session);
  private readonly api = inject(AdminApi);
  private readonly router = inject(Router);
  protected readonly brand = BRAND.name;
  protected readonly open = signal(false);
  protected readonly schema = signal<Schema | null>(null);
  protected readonly failed = signal(false);
  /** Menu groups the person has opened; the group of the section being edited always opens itself. */
  private readonly expanded = signal<ReadonlySet<string>>(new Set());
  private readonly url = toSignal(
    this.router.events.pipe(filter((e): e is NavigationEnd => e instanceof NavigationEnd), map((e) => e.urlAfterRedirects)),
    { initialValue: this.router.url },
  );
  protected readonly initials = computed(() => (this.session.user()?.name ?? '?').split(/\s+/).slice(0, 2).map((w) => w[0]).join(''));

  protected readonly main: { path: string; label: string; icon: IconName; permission?: string }[] = [
    { path: '/admin', label: 'Dashboard', icon: 'gauge' },
    { path: '/admin/messages', label: 'Messages', icon: 'mail', permission: 'messages.view' },
    { path: '/admin/requests', label: 'Service requests', icon: 'send', permission: 'messages.view' },
    { path: '/admin/bookings', label: 'Bookings', icon: 'clock', permission: 'messages.view' },
    { path: '/admin/ideas', label: 'Ideas', icon: 'lightbulb', permission: 'messages.view' },
    { path: '/admin/files', label: 'File sharing', icon: 'layers', permission: 'messages.view' },
    { path: '/admin/analytics', label: 'Visitors', icon: 'monitor', permission: 'users.view' },
    { path: '/admin/instagram', label: 'Instagram', icon: 'monitor', permission: 'users.view' },
    { path: '/admin/clients', label: 'Clients', icon: 'users', permission: 'users.view' },
    { path: '/admin/users', label: 'Users', icon: 'users', permission: 'users.view' },
  ];

  constructor() {
    const warn = (event: BeforeUnloadEvent): void => {
      if (this.session.drafts.size) event.preventDefault();
    };
    window.addEventListener('beforeunload', warn);
    inject(DestroyRef).onDestroy(() => window.removeEventListener('beforeunload', warn));
    const meta = inject(Meta);
    meta.addTag({ name: 'robots', content: 'noindex, nofollow' });
    inject(DestroyRef).onDestroy(() => meta.removeTag('name="robots"'));

    effect(() => {
      const key = /^\/admin\/content\/([\w-]+)/.exec(this.url())?.[1];
      const s = this.schema();
      const group = key && s ? Object.entries(s.groups).find(([, keys]) => keys.includes(key))?.[0] : undefined;
      if (group) untracked(() => this.expanded.update((set) => (set.has(group) ? set : new Set(set).add(group))));
    });

    if (this.session.can('website.manage')) {
      this.api.schema().then((s) => this.schema.set(s), () => this.failed.set(true));
    }
  }

  protected isOpen(group: string): boolean { return this.expanded().has(group); }
  protected toggle(group: string): void {
    this.expanded.update((set) => { const next = new Set(set); if (!next.delete(group)) next.add(group); return next; });
  }
  /** Close the phone drawer after choosing a page, but not when only a group header was pressed. */
  protected onNavigate(event: Event): void {
    if ((event.target as HTMLElement).closest('a')) this.open.set(false);
  }

  protected groups(schema: Schema): [string, string[]][] {
    return Object.entries(schema.groups);
  }

  protected async logout(): Promise<void> {
    if (this.session.drafts.size && !(await confirmAction({ title: 'Discard and sign out?', text: 'You have unpublished changes. Signing out discards them.', confirmText: 'Sign out', danger: true }))) return;
    const result = await this.api.logout().catch(() => null);
    this.session.drafts.clear();
    this.session.user.set(null);
    if (result?.logout_url) {
      window.location.assign(result.logout_url);
      return;
    }
    await this.router.navigate(['/admin/login']);
    void notify.success('You have been signed out.');
  }
}
