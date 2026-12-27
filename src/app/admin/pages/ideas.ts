import { notify } from '../../core/alerts';
import { DatePipe } from '@angular/common';
import { ChangeDetectionStrategy, Component, inject, signal } from '@angular/core';
import { AdminApi, MESSAGE_STATUSES, errorText, type Idea, type MessageStatus, type Page } from '../admin-api';
import { Session } from '../session';

@Component({
  selector: 'nx-admin-ideas',
  imports: [DatePipe],
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `
    <div>
      <h1 class="adm-title">Ideas</h1>
      <p class="adm-sub">Product ideas, problems and proposals submitted through the idea page.</p>
    </div>

    <div class="mt-5 flex flex-wrap gap-2" role="group" aria-label="Filter by status">
      <button type="button" class="adm-tab" [attr.aria-pressed]="status === ''" (click)="filter('')">All</button>
      @for (s of statuses; track s) { <button type="button" class="adm-tab" [attr.aria-pressed]="status === s" (click)="filter(s)">{{ label(s) }}</button> }
    </div>
    <form class="mt-3" (submit)="$event.preventDefault(); load(1)" role="search">
      <input class="nx-field sm:!w-80" type="search" placeholder="Search ideas…" aria-label="Search ideas" [value]="q" (input)="q = $any($event.target).value" />
    </form>

    @if (notice()) { <p class="adm-toast" [class.adm-toast--error]="noticeError()" role="status">{{ notice() }}</p> }

    @if (page(); as p) {
      <p class="mt-4 text-xs font-bold uppercase tracking-wider text-mist-600">{{ p.meta.total }} {{ p.meta.total === 1 ? 'idea' : 'ideas' }}</p>
      <ul class="mt-2 space-y-3">
        @for (i of p.data; track i.id) {
          <li class="adm-card overflow-hidden">
            <details class="group">
              <summary class="flex cursor-pointer list-none items-center gap-3 p-4 hover:bg-mist-50 [&::-webkit-details-marker]:hidden">
                <span class="adm-avatar">{{ i.name[0] }}</span>
                <span class="min-w-0 flex-1">
                  <span class="flex items-center gap-2"><strong class="truncate" [class.font-extrabold]="i.status === 'new'">{{ i.title }}</strong><span class="truncate text-xs text-mist-600">{{ i.category }}</span></span>
                  <span class="block truncate text-sm text-mist-700">{{ i.name }} · {{ i.description }}</span>
                </span>
                <span class="flex shrink-0 flex-col items-end gap-1">
                  <span class="adm-badge adm-badge--{{ i.status }}">{{ label(i.status) }}</span>
                  <span class="text-xs text-mist-600">{{ i.createdAt | date: 'd MMM y, HH:mm' }}</span>
                </span>
              </summary>
              <div class="border-t border-mist-200 bg-mist-50 p-4">
                <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-sm">
                  <strong>{{ i.name }}</strong>
                  <a class="font-bold text-brand-700 hover:underline" [href]="'mailto:' + i.email">{{ i.email }}</a>
                  @if (i.phone) { <span class="text-mist-700">{{ i.phone }}</span> }
                </div>
                <p class="mt-3 whitespace-pre-line break-words rounded-md bg-white p-4 text-sm leading-relaxed">{{ i.description }}</p>
                @if (i.attachmentName) {
                  <div class="mt-3">
                    <a class="nx-btn nx-btn--sm nx-btn--ghost-light" [href]="api.attachmentUrl(i.id)" download>
                      Download attachment · {{ i.attachmentName }}
                    </a>
                  </div>
                }
                @if (session.can('messages.manage')) {
                  <div class="mt-4 grid gap-3 sm:grid-cols-[12rem_1fr_auto] sm:items-start">
                    <select #st class="nx-field" aria-label="Status">
                      @for (s of statuses; track s) { <option [value]="s" [selected]="s === i.status">{{ label(s) }}</option> }
                    </select>
                    <textarea #notes class="nx-field !min-h-12" placeholder="Internal notes (not visible to the sender)" aria-label="Internal notes" [value]="i.notes ?? ''"></textarea>
                    <button type="button" class="nx-btn nx-btn--sm nx-btn--primary" (click)="save(i, st.value, notes.value)">Save</button>
                  </div>
                }
              </div>
            </details>
          </li>
        } @empty { <li class="adm-card p-8 text-center text-mist-600">No ideas match.</li> }
      </ul>
      @if (p.meta.lastPage > 1) {
        <div class="mt-5 flex items-center justify-center gap-3 text-sm">
          <button type="button" class="nx-btn nx-btn--sm nx-btn--ghost-light disabled:opacity-40" [disabled]="p.meta.currentPage <= 1" (click)="load(p.meta.currentPage - 1)">Previous</button>
          Page {{ p.meta.currentPage }} of {{ p.meta.lastPage }}
          <button type="button" class="nx-btn nx-btn--sm nx-btn--ghost-light disabled:opacity-40" [disabled]="p.meta.currentPage >= p.meta.lastPage" (click)="load(p.meta.currentPage + 1)">Next</button>
        </div>
      }
    } @else if (!notice()) {
      <div class="mt-5 space-y-3" role="status" aria-label="Loading">@for (n of [1, 2, 3]; track n) { <div class="adm-skeleton h-[4.5rem]"></div> }</div>
    }
  `,
})
export class IdeasPage {
  protected readonly api = inject(AdminApi);
  protected readonly session = inject(Session);
  protected readonly statuses = MESSAGE_STATUSES;
  protected readonly page = signal<Page<Idea> | null>(null);
  protected readonly notice = signal('');
  protected readonly noticeError = signal(false);
  private timer: ReturnType<typeof setTimeout> | undefined;
  protected q = '';
  protected status = '';

  constructor() { void this.load(1); }

  protected label(status: string): string { return status.replace('_', ' '); }
  protected filter(status: string): void { this.status = status; void this.load(1); }
  private say(text: string, error = false): void {
    clearTimeout(this.timer);
    this.notice.set(text);
    this.noticeError.set(error);
    if (text && !error) this.timer = setTimeout(() => this.notice.set(''), 3000);
  }

  protected async load(page: number): Promise<void> {
    try { this.page.set(await this.api.ideas({ status: this.status, q: this.q, page })); this.say(''); }
    catch (error) { this.say(errorText(error), true); }
  }

  protected async save(idea: Idea, status: string, notes: string): Promise<void> {
    try {
      const saved = await this.api.updateIdea(idea.id, status as MessageStatus, notes);
      this.page.update((p) => p && { ...p, data: p.data.map((i) => (i.id === saved.id ? saved : i)) });
      void notify.success(`Idea "${saved.title}" saved as ${this.label(saved.status)}.`);
    } catch (error) { void notify.error(`Changes not saved. ${errorText(error)}`); }
  }
}
