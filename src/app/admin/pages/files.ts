import { confirmAction, notify } from '../../core/alerts';
import { DatePipe } from '@angular/common';
import { ChangeDetectionStrategy, Component, inject, signal } from '@angular/core';
import { AdminApi, errorText, type Page, type SharedFile, type StaffOption } from '../admin-api';
import { Session } from '../session';

@Component({
  selector: 'nx-admin-files',
  imports: [DatePipe],
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `
    <div class="flex flex-wrap items-start justify-between gap-3">
      <div>
        <h1 class="adm-title">File sharing</h1>
        <p class="adm-sub">Share documents privately with other administrators in the system.</p>
      </div>
      <button type="button" class="nx-btn nx-btn--sm nx-btn--primary disabled:opacity-60" [disabled]="opening()" (click)="openFileSharing()">
        {{ opening() ? 'Opening…' : 'Open File Sharing' }}
      </button>
    </div>

    @if (notice()) { <p class="adm-toast" [class.adm-toast--error]="noticeError()" role="status">{{ notice() }}</p> }

    @if (session.can('messages.manage')) {
      <section class="adm-card mt-5 p-5">
        <h2 class="font-extrabold">Share a file</h2>
        <p class="adm-sub">Choose a recipient or share with all staff. Files are stored privately and downloaded through the dashboard.</p>
        <form #shareForm class="mt-4 grid gap-3 sm:grid-cols-2" (submit)="$event.preventDefault(); upload(shareForm, titleEl.value, noteEl.value, recipientEl.value, fileEl)">
          <div>
            <label class="nx-label" for="file-title">Title *</label>
            <input id="file-title" #titleEl class="nx-field" required maxlength="160" placeholder="e.g. Signed contract" />
          </div>
          <div>
            <label class="nx-label" for="file-recipient">Send to</label>
            <select id="file-recipient" #recipientEl class="nx-field">
              <option value="">All staff</option>
              @for (r of recipients(); track r.id) {
                <option [value]="r.id">{{ r.name }} ({{ r.email }})</option>
              }
            </select>
          </div>
          <div class="sm:col-span-2">
            <label class="nx-label" for="file-note">Note (optional)</label>
            <textarea id="file-note" #noteEl class="nx-field !min-h-12" maxlength="1000" placeholder="Short message for the recipient"></textarea>
          </div>
          <div class="sm:col-span-2">
            <label class="nx-label" for="file-input">File *</label>
            <input id="file-input" #fileEl class="nx-field" type="file" required accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.csv,.txt,.png,.jpg,.jpeg,.webp,.zip" />
            <p class="mt-1.5 text-xs text-mist-600">PDF, Office documents, CSV, TXT, images or ZIP, up to 20 MB.</p>
          </div>
          <div class="flex justify-end sm:col-span-2">
            <button type="submit" class="nx-btn nx-btn--sm nx-btn--primary disabled:opacity-60" [disabled]="busy()">{{ busy() ? 'Sharing…' : 'Share file' }}</button>
          </div>
        </form>
      </section>
    }

    <form class="mt-4" (submit)="$event.preventDefault(); load(1)" role="search">
      <input class="nx-field sm:!w-80" type="search" placeholder="Search files…" aria-label="Search files" [value]="q" (input)="q = $any($event.target).value" />
    </form>

    @if (page(); as p) {
      <p class="mt-4 text-xs font-bold uppercase tracking-wider text-mist-600">{{ p.meta.total }} {{ p.meta.total === 1 ? 'file' : 'files' }}</p>
      <ul class="mt-2 space-y-3">
        @for (f of p.data; track f.id) {
          <li class="adm-card flex flex-wrap items-start gap-4 p-4">
            <span class="adm-avatar">{{ (f.sharedBy || '?')[0] }}</span>
            <div class="min-w-0 flex-1">
              <div class="flex flex-wrap items-center gap-2">
                <strong class="break-words">{{ f.title }}</strong>
                <span class="adm-badge">{{ formatSize(f.size) }}</span>
              </div>
              <p class="mt-1 break-all text-xs text-mist-600">
                {{ f.fileName }} · from {{ f.sharedBy || 'System' }} → {{ f.recipientName || 'All staff' }} · {{ f.createdAt | date: 'd MMM y, HH:mm' }}
              </p>
              @if (f.note) {
                <p class="mt-2 whitespace-pre-line break-words rounded-md bg-mist-50 p-3 text-sm text-mist-700">{{ f.note }}</p>
              }
            </div>
            <div class="flex shrink-0 flex-wrap gap-2">
              <a class="nx-btn nx-btn--sm nx-btn--ghost-light" [href]="api.fileUrl(f.id)" download>Download</a>
              @if (session.can('messages.manage') && f.sharedById === session.user()?.id) {
                <button type="button" class="nx-btn nx-btn--sm nx-btn--ghost-light text-danger" (click)="remove(f)">Delete</button>
              }
            </div>
          </li>
        } @empty { <li class="adm-card p-8 text-center text-mist-600">No files have been shared yet.</li> }
      </ul>
      @if (p.meta.lastPage > 1) {
        <div class="mt-5 flex items-center justify-center gap-3 text-sm">
          <button type="button" class="nx-btn nx-btn--sm nx-btn--ghost-light disabled:opacity-40" [disabled]="p.meta.currentPage <= 1" (click)="load(p.meta.currentPage - 1)">Previous</button>
          Page {{ p.meta.currentPage }} of {{ p.meta.lastPage }}
          <button type="button" class="nx-btn nx-btn--sm nx-btn--ghost-light disabled:opacity-40" [disabled]="p.meta.currentPage >= p.meta.lastPage" (click)="load(p.meta.currentPage + 1)">Next</button>
        </div>
      }
    } @else if (!notice()) {
      <div class="mt-5 space-y-3" role="status" aria-label="Loading">@for (n of [1, 2]; track n) { <div class="adm-skeleton h-24"></div> }</div>
    }
  `,
})
export class FilesPage {
  protected readonly api = inject(AdminApi);
  protected readonly session = inject(Session);
  protected readonly page = signal<Page<SharedFile> | null>(null);
  protected readonly recipients = signal<StaffOption[]>([]);
  protected readonly notice = signal('');
  protected readonly noticeError = signal(false);
  protected readonly busy = signal(false);
  protected readonly opening = signal(false);
  protected q = '';

  constructor() {
    void this.load(1);
    if (this.session.can('messages.manage')) {
      this.api.fileRecipients().then((r) => this.recipients.set(r.data), () => undefined);
    }
  }

  protected formatSize(bytes: number): string {
    if (bytes < 1024) return `${bytes} B`;
    if (bytes < 1024 * 1024) return `${Math.round(bytes / 1024)} KB`;
    return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
  }

  private say(text: string, error = false): void {
    this.notice.set(text);
    this.noticeError.set(error);
    if (text && !error) setTimeout(() => this.notice.set(''), 3000);
  }

  protected async openFileSharing(): Promise<void> {
    if (this.opening()) return;
    this.opening.set(true);
    try {
      const { url } = await this.api.fileSsoLink();
      window.location.href = url;
    } catch (error) {
      void notify.error(`File sharing could not be opened. ${errorText(error)}`);
      this.opening.set(false);
    }
  }

  protected async load(page: number): Promise<void> {
    try {
      this.page.set(await this.api.files({ q: this.q, page }));
      this.say('');
    } catch (error) {
      this.say(errorText(error), true);
    }
  }

  protected async upload(form: HTMLFormElement, title: string, note: string, recipientId: string, fileInput: HTMLInputElement): Promise<void> {
    if (this.busy()) return;
    const file = fileInput.files?.[0];
    if (!title.trim() || !file) {
      void notify.warning('Add a title and choose a file.');
      return;
    }
    const body = new FormData();
    body.append('title', title.trim());
    if (note.trim()) body.append('note', note.trim());
    if (recipientId) body.append('recipient_id', recipientId);
    body.append('file', file, file.name);

    this.busy.set(true);
    try {
      const created = await this.api.shareFile(body);
      this.page.update((p) => (p ? { ...p, data: [created, ...p.data], meta: { ...p.meta, total: p.meta.total + 1 } } : p));
      form.reset();
      fileInput.value = '';
      void notify.success(`"${created.title}" shared${created.recipientName ? ` with ${created.recipientName}` : ''}.`);
    } catch (error) {
      void notify.error(`File not shared. ${errorText(error)}`);
    } finally {
      this.busy.set(false);
    }
  }

  protected async remove(file: SharedFile): Promise<void> {
    if (!(await confirmAction({ title: `Delete "${file.title}"?`, text: 'The recipient will no longer be able to download it.', confirmText: 'Delete', danger: true }))) return;
    try {
      await this.api.deleteFile(file.id);
      this.page.update((p) => (p ? { ...p, data: p.data.filter((f) => f.id !== file.id), meta: { ...p.meta, total: Math.max(0, p.meta.total - 1) } } : p));
      void notify.success(`"${file.title}" deleted.`);
    } catch (error) {
      void notify.error(`File not deleted. ${errorText(error)}`);
    }
  }
}
