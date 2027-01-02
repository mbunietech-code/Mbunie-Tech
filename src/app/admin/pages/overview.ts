import { DatePipe } from '@angular/common';
import { ChangeDetectionStrategy, Component, inject, signal } from '@angular/core';
import { RouterLink } from '@angular/router';
import { AdminApi, errorText, type Analytics, type Overview } from '../admin-api';
import { Session } from '../session';

@Component({
  selector: 'nx-admin-overview',
  imports: [RouterLink, DatePipe],
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `
    <h1 class="adm-title">Dashboard</h1>
    <p class="adm-sub">What is happening on the website today.</p>
    @if (error()) { <p class="mt-4 rounded-md border border-danger bg-white p-3 text-danger" role="alert">{{ error() }}</p> }
    @if (traffic(); as t) {
      <h2 class="adm-section-title mt-6">Website traffic · last 30 days</h2>
      <div class="mt-3 grid grid-cols-2 gap-4 md:max-w-xl">
        @for (s of [['Visitors', t.visits], ['Page views', t.views]]; track s[0]) {
          <a routerLink="/admin/analytics" class="adm-card block p-5 transition-shadow hover:shadow-md">
            <p class="text-3xl font-extrabold tracking-tight">{{ s[1] }}</p>
            <p class="mt-1 text-sm text-mist-600">{{ s[0] }}</p>
          </a>
        }
      </div>
    }
    @if (data(); as d) {
      <div class="mt-6 grid grid-cols-2 gap-4 md:grid-cols-3 xl:grid-cols-6">
        @for (card of cards(d); track card.label) {
          <a [routerLink]="card.link" class="adm-card group block p-5 transition-shadow hover:shadow-md">
            <p class="text-3xl font-extrabold tracking-tight">{{ card.value }}</p>
            <p class="mt-1 flex items-center justify-between text-sm text-mist-600">{{ card.label }}<span class="text-brand-600 opacity-0 transition-opacity group-hover:opacity-100" aria-hidden="true">→</span></p>
            @if (card.hot) { <span class="adm-badge adm-badge--new mt-3">Unread</span> }
          </a>
        }
      </div>
      @if (session.can('website.manage')) {
        <h2 class="adm-section-title mt-8">Quick actions</h2>
        <div class="mt-3 flex flex-wrap gap-2">
          @for (action of actions; track action.key) { <a [routerLink]="['/admin/content', action.key]" class="nx-btn nx-btn--sm nx-btn--ghost-light">{{ action.label }}</a> }
        </div>
      }
      <div class="mt-8 grid grid-cols-1 gap-6 xl:grid-cols-2">
        <section class="adm-card min-w-0 p-5">
          <div class="flex items-center justify-between">
            <h2 class="font-extrabold">Latest messages</h2>
            @if (session.can('messages.view')) { <a routerLink="/admin/messages" class="adm-linkbtn">View all</a> }
          </div>
          <ul class="mt-3 divide-y divide-mist-200">
            @for (m of d.recentMessages; track m.id) {
              <li class="flex gap-3 py-3 text-sm">
                <span class="adm-avatar">{{ m.name[0] }}</span>
                <span class="min-w-0 flex-1">
                  <span class="flex flex-wrap items-center justify-between gap-x-3"><strong>{{ m.name }}</strong><span class="text-xs text-mist-600">{{ m.createdAt | date: 'd MMM, HH:mm' }}</span></span>
                  <span class="block text-xs text-mist-600">{{ m.service }}</span>
                  <span class="mt-0.5 block truncate text-mist-700">{{ m.message }}</span>
                </span>
              </li>
            } @empty { <li class="py-6 text-center text-sm text-mist-600">No messages yet. New enquiries from the Contact form appear here.</li> }
          </ul>
        </section>
        <section class="adm-card min-w-0 p-5">
          <h2 class="font-extrabold">Recent activity</h2>
          <ul class="mt-3 divide-y divide-mist-200">
            @for (a of d.recentActivity; track a.id) {
              <li class="flex items-start justify-between gap-3 py-3 text-sm">
                <span><strong class="mr-1">{{ a.user ?? 'System' }}</strong><span class="text-mist-700">{{ describe(a.action) }}</span></span>
                <span class="shrink-0 text-xs text-mist-600">{{ a.createdAt | date: 'd MMM, HH:mm' }}</span>
              </li>
            } @empty { <li class="py-6 text-center text-sm text-mist-600">Nothing yet. Publishing or uploading will be listed here.</li> }
          </ul>
        </section>
      </div>
    } @else if (!error()) {
      <div class="mt-6 grid grid-cols-2 gap-4 md:grid-cols-3 xl:grid-cols-6" role="status" aria-label="Loading">
        @for (n of [1, 2, 3, 4, 5, 6]; track n) { <div class="adm-skeleton h-28"></div> }
      </div>
    }
  `,
})
export class OverviewPage {
  protected readonly session = inject(Session);
  protected readonly data = signal<Overview | null>(null);
  protected readonly error = signal('');
  protected readonly traffic = signal<Analytics | null>(null);
  protected readonly actions = [
    { key: 'services', label: 'Manage services' },
    { key: 'products', label: 'Manage products' },
    { key: 'home', label: 'Edit home page' },
  ];

  constructor() {
    const api = inject(AdminApi);
    api.overview().then((d) => this.data.set(d), (e) => this.error.set(errorText(e)));
    // Same permission as the Visitors page. A failure here must not break the dashboard.
    if (this.session.can('users.view')) api.analytics(30).then((t) => this.traffic.set(t), () => {});
  }

  /** "website.published" becomes a sentence a person can read. */
  protected describe(action: string): string {
    const [name, detail] = action.split(' ');
    const what = detail?.replace(/[()]/g, '');
    const text: Record<string, string> = {
      'website.published': 'published', 'website.restored': 'restored an earlier version of', 'website.reset': 'reset',
      'website.picture_uploaded': 'uploaded a picture',
    };
    return `${text[name] ?? name.replace(/[._]/g, ' ')}${what ? ' ' + what : ''}`;
  }

  protected cards(d: Overview) {
    return [
      { label: 'New messages', value: d.counts.newMessages, link: '/admin/messages', hot: d.counts.newMessages > 0 },
      { label: 'New bookings', value: d.counts.newBookings ?? 0, link: '/admin/bookings', hot: (d.counts.newBookings ?? 0) > 0 },
      { label: 'New ideas', value: d.counts.newIdeas ?? 0, link: '/admin/ideas', hot: (d.counts.newIdeas ?? 0) > 0 },
      { label: 'Services', value: d.counts.services, link: '/admin/content/services', hot: false },
      { label: 'Products', value: d.counts.products, link: '/admin/content/products', hot: false },
    ];
  }
}
