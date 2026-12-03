import { ChangeDetectionStrategy, Component, DestroyRef, inject, signal } from '@angular/core';
import { Meta } from '@angular/platform-browser';
import { Router, RouterLink, RouterLinkActive, RouterOutlet } from '@angular/router';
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
    <div class="min-h-screen bg-mist-100 text-ink-950 lg:grid lg:grid-cols-[17rem_1fr]">
      <header class="flex items-center justify-between bg-ink-950 px-4 py-3 text-white lg:hidden">
        <strong class="font-display">{{ brand }} Admin</strong>
        <button type="button" class="flex h-11 w-11 items-center justify-center" (click)="open.set(!open())" [attr.aria-expanded]="open()" aria-label="Menu">
          <nx-icon [name]="open() ? 'x' : 'menu'" [size]="22" />
        </button>
      </header>

      <aside class="bg-ink-950 text-mist-300 lg:sticky lg:top-0 lg:flex lg:h-screen lg:flex-col" [class.hidden]="!open()">
        <p class="hidden px-5 py-5 font-display text-lg font-extrabold text-white lg:block">{{ brand }} <span class="text-brand-400">Admin</span></p>
        <nav class="flex-1 overflow-y-auto px-3 pb-6" aria-label="Admin" (click)="open.set(false)">
          @for (link of main; track link.path) {
            @if (!link.permission || session.can(link.permission)) {
              <a [routerLink]="link.path" routerLinkActive="!bg-brand-400 !text-ink-950" [routerLinkActiveOptions]="{ exact: true }"
                 class="flex min-h-11 items-center gap-3 rounded px-3 text-sm font-bold hover:bg-white/10 hover:text-white">
                <nx-icon [name]="link.icon" [size]="17" /> {{ link.label }}
              </a>
            }
          }
          @if (session.can('website.manage')) {
            @if (schema(); as s) {
              @for (group of groups(s); track group[0]) {
                <p class="px-3 pb-1 pt-5 text-[0.68rem] font-extrabold uppercase tracking-[0.14em] text-mist-500">{{ group[0] }}</p>
                @for (key of group[1]; track key) {
                  <a [routerLink]="['/admin/content', key]" routerLinkActive="!bg-brand-400 !text-ink-950"
                     class="block rounded px-3 py-2 text-sm hover:bg-white/10 hover:text-white">{{ s.sections[key].label }}</a>
                }
              }
            }
          }
        </nav>
        <div class="border-t border-white/10 p-3 text-sm">
          <p class="truncate px-3 text-white">{{ session.user()?.name }}</p>
          <div class="mt-1 flex gap-1">
            <a routerLink="/admin/account" class="rounded px-3 py-2 hover:bg-white/10">Account</a>
            <a href="/" target="_blank" rel="noopener" class="rounded px-3 py-2 hover:bg-white/10">View site</a>
            <button type="button" class="rounded px-3 py-2 hover:bg-white/10" (click)="logout()">Sign out</button>
          </div>
        </div>
      </aside>

      <main class="min-w-0 p-4 sm:p-6 lg:p-8">
        @if (failed()) { <p class="mb-4 rounded border border-danger bg-white p-3 text-sm text-danger" role="alert">The content menu could not be loaded. Reload to try again.</p> }
        <router-outlet />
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

  protected readonly main: { path: string; label: string; icon: IconName; permission?: string }[] = [
    { path: '/admin', label: 'Dashboard', icon: 'gauge' },
    { path: '/admin/messages', label: 'Messages', icon: 'mail', permission: 'messages.view' },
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
    if (this.session.can('website.manage')) {
      this.api.schema().then((s) => this.schema.set(s), () => this.failed.set(true));
    }
  }

  protected groups(schema: Schema): [string, string[]][] {
    return Object.entries(schema.groups);
  }

  protected async logout(): Promise<void> {
    if (this.session.drafts.size && !confirm('You have unpublished changes. Sign out and discard them?')) return;
    await this.api.logout().catch(() => undefined);
    this.session.drafts.clear();
    this.session.user.set(null);
    await this.router.navigate(['/admin/login']);
  }
}
