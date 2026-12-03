import { DatePipe } from '@angular/common';
import { ChangeDetectionStrategy, Component, inject, signal } from '@angular/core';
import { RouterLink } from '@angular/router';
import { AdminApi, errorText, type Overview } from '../admin-api';
import { Session } from '../session';

@Component({
  selector: 'nx-admin-overview',
  imports: [RouterLink, DatePipe],
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `
    <h1 class="font-display text-2xl font-extrabold">Dashboard</h1>
    @if (error()) { <p class="mt-4 text-danger" role="alert">{{ error() }}</p> }
    @if (data(); as d) {
      <div class="mt-5 grid grid-cols-2 gap-4 lg:grid-cols-4">
        @for (card of cards(d); track card.label) {
          <a [routerLink]="card.link" class="nx-card block border-t-4 !border-t-brand-400 p-5">
            <p class="text-3xl font-extrabold">{{ card.value }}</p>
            <p class="mt-1 text-sm text-mist-600">{{ card.label }}</p>
          </a>
        }
      </div>
      @if (session.can('website.manage')) {
        <h2 class="mt-8 font-bold">Quick actions</h2>
        <div class="mt-3 flex flex-wrap gap-3">
          @for (action of actions; track action.key) { <a [routerLink]="['/admin/content', action.key]" class="nx-btn nx-btn--sm nx-btn--primary">{{ action.label }}</a> }
        </div>
      }
      <div class="mt-8 grid gap-6 xl:grid-cols-2">
        <section class="rounded-lg bg-white p-5">
          <h2 class="font-bold">Latest messages</h2>
          <ul class="mt-3 divide-y divide-mist-200">
            @for (m of d.recentMessages; track m.id) {
              <li class="py-2 text-sm"><strong>{{ m.name }}</strong> · {{ m.service }}<span class="block truncate text-mist-600">{{ m.message }}</span></li>
            } @empty { <li class="py-2 text-sm text-mist-600">No messages yet.</li> }
          </ul>
        </section>
        <section class="rounded-lg bg-white p-5">
          <h2 class="font-bold">Recent activity</h2>
          <ul class="mt-3 divide-y divide-mist-200">
            @for (a of d.recentActivity; track a.id) {
              <li class="flex justify-between gap-3 py-2 text-sm"><span>{{ a.user ?? 'System' }}: {{ a.action }}</span><span class="shrink-0 text-mist-600">{{ a.createdAt | date: 'd MMM, HH:mm' }}</span></li>
            } @empty { <li class="py-2 text-sm text-mist-600">Nothing yet.</li> }
          </ul>
        </section>
      </div>
    } @else if (!error()) { <p class="mt-5 text-mist-600" role="status">Loading…</p> }
  `,
})
export class OverviewPage {
  protected readonly session = inject(Session);
  protected readonly data = signal<Overview | null>(null);
  protected readonly error = signal('');
  protected readonly actions = [
    { key: 'services', label: 'Manage services' },
    { key: 'products', label: 'Manage products' },
    { key: 'projects', label: 'Manage projects' },
    { key: 'home', label: 'Edit home page' },
  ];

  constructor() {
    inject(AdminApi).overview().then((d) => this.data.set(d), (e) => this.error.set(errorText(e)));
  }

  protected cards(d: Overview) {
    return [
      { label: 'New messages', value: d.counts.newMessages, link: '/admin/messages' },
      { label: 'Services', value: d.counts.services, link: '/admin/content/services' },
      { label: 'Projects', value: d.counts.projects, link: '/admin/content/projects' },
      { label: 'Products', value: d.counts.products, link: '/admin/content/products' },
    ];
  }
}
