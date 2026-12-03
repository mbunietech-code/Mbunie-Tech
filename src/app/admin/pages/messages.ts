import { DatePipe } from '@angular/common';
import { ChangeDetectionStrategy, Component, inject, signal } from '@angular/core';
import { AdminApi, MESSAGE_STATUSES, errorText, type Message, type MessageStatus, type Page } from '../admin-api';
import { Session } from '../session';

@Component({
  selector: 'nx-admin-messages',
  imports: [DatePipe],
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `
    <div class="flex flex-wrap items-center justify-between gap-3">
      <h1 class="font-display text-2xl font-extrabold">Messages</h1>
      @if (session.can('messages.manage')) { <a class="nx-btn nx-btn--sm nx-btn--ghost-light" [href]="exportUrl()" download>Export CSV</a> }
    </div>
    <form class="mt-4 flex flex-wrap gap-3" (submit)="$event.preventDefault(); load(1)">
      <input class="nx-field !w-64" type="search" placeholder="Search name, email or text" aria-label="Search" [value]="q" (input)="q = $any($event.target).value" />
      <select class="nx-field !w-48" aria-label="Status" (change)="status = $any($event.target).value; load(1)">
        <option value="">All except spam</option>
        @for (s of statuses; track s) { <option [value]="s">{{ label(s) }}</option> }
      </select>
      <button class="nx-btn nx-btn--sm nx-btn--primary" type="submit">Search</button>
    </form>
    @if (notice()) { <p class="mt-3 text-sm font-bold" role="status">{{ notice() }}</p> }
    @if (page(); as p) {
      <ul class="mt-4 space-y-3">
        @for (m of p.data; track m.id) {
          <li class="rounded-lg bg-white p-4">
            <details>
              <summary class="flex cursor-pointer flex-wrap justify-between gap-2">
                <span><strong>{{ m.name }}</strong> · {{ m.service }}</span>
                <span class="text-sm text-mist-600"><span class="rounded bg-brand-100 px-2 py-0.5 font-bold text-ink-950">{{ label(m.status) }}</span> {{ m.createdAt | date: 'd MMM y, HH:mm' }}</span>
              </summary>
              <p class="mt-3 text-sm"><a class="font-bold text-brand-700" [href]="'mailto:' + m.email">{{ m.email }}</a></p>
              <p class="mt-2 whitespace-pre-line break-words text-sm">{{ m.message }}</p>
              @if (session.can('messages.manage')) {
                <div class="mt-4 grid gap-3 sm:grid-cols-[12rem_1fr_auto] sm:items-start">
                  <select #st class="nx-field" aria-label="Status">
                    @for (s of statuses; track s) { <option [value]="s" [selected]="s === m.status">{{ label(s) }}</option> }
                  </select>
                  <textarea #notes class="nx-field !min-h-12" placeholder="Internal notes" aria-label="Internal notes" [value]="m.notes ?? ''"></textarea>
                  <button type="button" class="nx-btn nx-btn--sm nx-btn--primary" (click)="save(m, st.value, notes.value)">Save</button>
                </div>
              }
            </details>
          </li>
        } @empty { <li class="rounded-lg bg-white p-4 text-mist-600">No messages match.</li> }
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
export class MessagesPage {
  private readonly api = inject(AdminApi);
  protected readonly session = inject(Session);
  protected readonly statuses = MESSAGE_STATUSES;
  protected readonly page = signal<Page<Message> | null>(null);
  protected readonly notice = signal('');
  protected q = '';
  protected status = '';

  constructor() { void this.load(1); }

  protected label(status: string): string { return status.replace('_', ' '); }
  protected exportUrl(): string { return `/api/admin/messages/export?${new URLSearchParams({ status: this.status, q: this.q })}`; }

  protected async load(page: number): Promise<void> {
    try { this.page.set(await this.api.messages({ status: this.status, q: this.q, page })); this.notice.set(''); }
    catch (error) { this.notice.set(errorText(error)); }
  }

  protected async save(message: Message, status: string, notes: string): Promise<void> {
    try {
      const saved = await this.api.updateMessage(message.id, status as MessageStatus, notes);
      this.page.update((p) => p && { ...p, data: p.data.map((m) => (m.id === saved.id ? saved : m)) });
      this.notice.set('Saved.');
    } catch (error) { this.notice.set(errorText(error)); }
  }
}
