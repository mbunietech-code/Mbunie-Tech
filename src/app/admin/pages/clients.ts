import { DatePipe } from '@angular/common';
import { ChangeDetectionStrategy, Component, inject, signal } from '@angular/core';
import { AdminApi, errorText, type ClientPage } from '../admin-api';

@Component({
  selector: 'nx-admin-clients',
  imports: [DatePipe],
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `
    <h1 class="adm-title">Clients</h1>
    <p class="adm-sub">People who registered or signed in on the website.</p>

    @if (error()) { <p class="adm-toast adm-toast--error" role="alert">{{ error() }}</p> }

    @if (page(); as p) {
      <dl class="mt-5 grid gap-3 sm:grid-cols-3">
        @for (s of [['Registered', p.stats.total], ['New in 30 days', p.stats.newThisMonth], ['Signed in, last 30 days', p.stats.activeThisMonth]]; track s[0]) {
          <div class="adm-card p-4">
            <dt class="adm-section-title">{{ s[0] }}</dt>
            <dd class="mt-1 text-2xl font-extrabold">{{ s[1] }}</dd>
          </div>
        }
      </dl>
    }

    <form class="mt-5" (submit)="$event.preventDefault(); load(1)" role="search">
      <input class="nx-field sm:!w-80" type="search" placeholder="Search name or email…" aria-label="Search clients" (input)="q = $any($event.target).value" />
    </form>

    @if (page(); as p) {
      <ul class="mt-4 space-y-3">
        @for (c of p.data; track c.id) {
          <li class="adm-card flex flex-wrap items-center gap-3 p-4 text-sm">
            <span class="adm-avatar">{{ c.name[0] }}</span>
            <div class="min-w-0 flex-1">
              <p><strong class="text-base">{{ c.name }}</strong> @if (c.company && c.company !== c.name) { <span class="text-mist-600">· {{ c.company }}</span> }</p>
              <p class="break-all text-mist-600"><a class="adm-linkbtn" [href]="'mailto:' + c.email">{{ c.email }}</a> @if (c.phone) { · <a class="adm-linkbtn" [href]="'tel:' + c.phone">{{ c.phone }}</a> }</p>
            </div>
            <p class="w-full text-mist-600 sm:w-auto sm:text-right">
              Registered {{ c.registeredAt | date: 'd MMM y' }}<br />
              @if (c.lastLoginAt) { Last sign-in {{ c.lastLoginAt | date: 'd MMM y, HH:mm' }} } @else { Never signed in }
            </p>
          </li>
        } @empty { <li class="adm-card p-8 text-center text-mist-600">No clients found.</li> }
      </ul>
      @if (p.meta.lastPage > 1) {
        <div class="mt-5 flex items-center justify-center gap-3 text-sm">
          <button type="button" class="nx-btn nx-btn--sm nx-btn--ghost-light disabled:opacity-40" [disabled]="p.meta.currentPage <= 1" (click)="load(p.meta.currentPage - 1)">Previous</button>
          Page {{ p.meta.currentPage }} of {{ p.meta.lastPage }}
          <button type="button" class="nx-btn nx-btn--sm nx-btn--ghost-light disabled:opacity-40" [disabled]="p.meta.currentPage >= p.meta.lastPage" (click)="load(p.meta.currentPage + 1)">Next</button>
        </div>
      }
    } @else if (!error()) {
      <div class="mt-5 space-y-3" role="status" aria-label="Loading">@for (n of [1, 2, 3]; track n) { <div class="adm-skeleton h-24"></div> }</div>
    }
  `,
})
export class ClientsPage {
  private readonly api = inject(AdminApi);
  protected readonly page = signal<ClientPage | null>(null);
  protected readonly error = signal('');
  protected q = '';

  constructor() {
    void this.load(1);
  }

  protected async load(page: number): Promise<void> {
    this.error.set('');
    try { this.page.set(await this.api.clients({ q: this.q, page })); }
    catch (error) { this.error.set(errorText(error)); }
  }
}
