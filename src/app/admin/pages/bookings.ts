import { DatePipe } from '@angular/common';
import { ChangeDetectionStrategy, Component, inject, signal } from '@angular/core';
import { notify } from '../../core/alerts';
import { AdminApi, BOOKING_STATUSES, errorText, type Booking, type BookingStatus, type Page } from '../admin-api';
import { Session } from '../session';

@Component({
  selector: 'nx-admin-bookings',
  imports: [DatePipe],
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `
    <div>
      <h1 class="adm-title">Bookings</h1>
      <p class="adm-sub">Consultation requests. Confirming or cancelling emails the person when email is set up.</p>
    </div>

    <div class="mt-5 flex flex-wrap gap-2" role="group" aria-label="Filter by status">
      <button type="button" class="adm-tab" [attr.aria-pressed]="status === ''" (click)="filter('')">All</button>
      @for (s of statuses; track s) { <button type="button" class="adm-tab" [attr.aria-pressed]="status === s" (click)="filter(s)">{{ s }}</button> }
    </div>
    <form class="mt-3" (submit)="$event.preventDefault(); load(1)" role="search">
      <input class="nx-field sm:!w-80" type="search" placeholder="Search bookings…" aria-label="Search bookings" [value]="q" (input)="q = $any($event.target).value" />
    </form>

    @if (failure()) { <p class="adm-toast adm-toast--error" role="alert">{{ failure() }}</p> }

    @if (page(); as p) {
      <ul class="mt-4 space-y-3">
        @for (b of p.data; track b.id) {
          <li class="adm-card p-4">
            <div class="flex flex-wrap items-start justify-between gap-2">
              <div class="min-w-0">
                <strong>{{ b.startsAt | date: 'EEE d MMM y, HH:mm' }}</strong>
                <p class="text-sm text-mist-700">{{ b.name }} · {{ b.topic }}</p>
              </div>
              <span class="adm-badge adm-badge--{{ b.status }}">{{ b.status }}</span>
            </div>
            <p class="mt-2 flex flex-wrap gap-x-4 text-sm">
              <a class="font-bold text-brand-700 hover:underline" [href]="'mailto:' + b.email">{{ b.email }}</a>
              @if (b.phone) { <a class="text-mist-700" [href]="'tel:' + b.phone">{{ b.phone }}</a> }
            </p>
            @if (b.message) { <p class="mt-2 whitespace-pre-line break-words rounded-md bg-mist-50 p-3 text-sm">{{ b.message }}</p> }
            @if (session.can('messages.manage')) {
              <div class="mt-3 grid gap-3 sm:grid-cols-[12rem_1fr_auto] sm:items-start">
                <select #st class="nx-field" aria-label="Status">
                  @for (s of statuses; track s) { <option [value]="s" [selected]="s === b.status">{{ s }}</option> }
                </select>
                <textarea #notes class="nx-field !min-h-12" placeholder="Internal notes" aria-label="Internal notes" [value]="b.notes ?? ''"></textarea>
                <button type="button" class="nx-btn nx-btn--sm nx-btn--primary" (click)="save(b, st.value, notes.value)">Save</button>
              </div>
            }
          </li>
        } @empty { <li class="adm-card p-8 text-center text-mist-600">No bookings match.</li> }
      </ul>
      @if (p.meta.lastPage > 1) {
        <div class="mt-5 flex items-center justify-center gap-3 text-sm">
          <button type="button" class="nx-btn nx-btn--sm nx-btn--ghost-light disabled:opacity-40" [disabled]="p.meta.currentPage <= 1" (click)="load(p.meta.currentPage - 1)">Previous</button>
          Page {{ p.meta.currentPage }} of {{ p.meta.lastPage }}
          <button type="button" class="nx-btn nx-btn--sm nx-btn--ghost-light disabled:opacity-40" [disabled]="p.meta.currentPage >= p.meta.lastPage" (click)="load(p.meta.currentPage + 1)">Next</button>
        </div>
      }
    } @else if (!failure()) {
      <div class="mt-5 space-y-3" role="status" aria-label="Loading">@for (n of [1, 2, 3]; track n) { <div class="adm-skeleton h-[4.5rem]"></div> }</div>
    }
  `,
})
export class BookingsPage {
  private readonly api = inject(AdminApi);
  protected readonly session = inject(Session);
  protected readonly statuses = BOOKING_STATUSES;
  protected readonly page = signal<Page<Booking> | null>(null);
  protected readonly failure = signal('');
  protected q = '';
  protected status = '';

  constructor() { void this.load(1); }

  protected filter(status: string): void { this.status = status; void this.load(1); }

  protected async load(page: number): Promise<void> {
    try { this.page.set(await this.api.bookings({ status: this.status, q: this.q, page })); this.failure.set(''); }
    catch (error) { this.failure.set(errorText(error)); }
  }

  protected async save(booking: Booking, status: string, notes: string): Promise<void> {
    try {
      const saved = await this.api.updateBooking(booking.id, status as BookingStatus, notes);
      this.page.update((p) => p && { ...p, data: p.data.map((b) => (b.id === saved.id ? saved : b)) });
      void notify.success('Booking saved.');
    } catch (error) { void notify.error(`Changes not saved. ${errorText(error)}`); }
  }
}
