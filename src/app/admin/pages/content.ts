import { confirmAction, notify } from '../../core/alerts';
import { DatePipe } from '@angular/common';
import { ChangeDetectionStrategy, Component, effect, inject, input, signal, untracked } from '@angular/core';
import { AdminApi, errorText, fieldErrors, type Content, type Data, type Schema, type Version } from '../admin-api';
import { AdminField } from '../field';
import { Session } from '../session';

/** One editor for every section: the server's schema decides what appears. */
@Component({
  selector: 'nx-admin-content',
  imports: [AdminField, DatePipe],
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `
    @if (loadError()) { <p class="rounded-md border border-danger bg-white p-3 text-danger" role="alert">{{ loadError() }}</p> }
    @if (view(); as v) {
      <form class="mx-auto max-w-4xl" (submit)="publish($event)" novalidate>
        <div class="sticky top-0 z-20 -mx-4 flex flex-wrap items-center justify-between gap-3 border-b border-mist-200 bg-mist-50/95 px-4 py-3 backdrop-blur sm:-mx-8 sm:px-8 lg:-mx-10 lg:-mt-8 lg:px-10 lg:pt-6">
          <div class="min-w-0">
            <h1 class="adm-title truncate">{{ v.section.label }}</h1>
            <p class="adm-sub !mt-0.5">{{ v.section.help }}</p>
          </div>
          <div class="flex items-center gap-2">
            @if (dirty()) {
              <span class="adm-badge adm-badge--new">Unpublished changes</span>
              <button type="button" class="nx-btn nx-btn--sm nx-btn--ghost-light" (click)="discard()" [disabled]="busy()">Discard</button>
            }
            <button type="submit" class="nx-btn nx-btn--sm nx-btn--primary disabled:cursor-not-allowed disabled:opacity-50" [disabled]="busy() || !dirty()">{{ busy() ? 'Working…' : 'Publish' }}</button>
          </div>
        </div>
        @if (message()) {
          <p class="mt-4 rounded-md border-l-4 bg-white p-3 text-sm font-bold shadow-sm" [class.border-danger]="failed()" [class.text-danger]="failed()" [class.border-brand-500]="!failed()" role="status">{{ message() }}</p>
        }

        <div class="mt-5 space-y-4">
          @for (field of v.fields; track field[1]) {
            <nx-admin-field [field]="field[1]" [parent]="v.data" [name]="field[0]" [path]="'data.' + field[0]" [errors]="errors()" [icons]="v.icons" (changed)="edited()" />
          }
        </div>
      </form>

      <section class="adm-card mx-auto mt-8 max-w-4xl p-5">
        <h2 class="font-extrabold">Earlier versions</h2>
        <p class="adm-sub">The last 30 versions are kept. Restoring one publishes it straight away.</p>
        <ul class="mt-2 divide-y divide-mist-200">
          @for (version of versions(); track version.id) {
            <li class="flex flex-wrap items-center justify-between gap-2 py-2.5 text-sm">
              <span>{{ version.createdAt | date: 'd MMM y, HH:mm' }} · {{ version.user ?? 'System' }} @if (version.note) { <span class="text-mist-600">· {{ version.note }}</span> }</span>
              <button type="button" class="adm-linkbtn" (click)="restore(version.id)" [disabled]="busy()">Restore</button>
            </li>
          } @empty { <li class="py-3 text-sm text-mist-600">No earlier versions yet.</li> }
        </ul>
        <button type="button" class="adm-linkbtn adm-linkbtn--danger mt-3" (click)="reset()" [disabled]="busy()">Reset this section to the original content</button>
      </section>
    } @else if (!loadError()) {
      <div class="mx-auto max-w-4xl space-y-4" role="status" aria-label="Loading">
        <div class="adm-skeleton h-12 w-1/2"></div>
        @for (n of [1, 2, 3]; track n) { <div class="adm-skeleton h-24"></div> }
      </div>
    }
  `,
})
export class ContentPage {
  readonly key = input.required<string>();
  private readonly api = inject(AdminApi);
  private readonly session = inject(Session);
  private schema: Schema | null = null;

  protected readonly view = signal<{ key: string; section: Schema['sections'][string]; fields: [string, Schema['sections'][string]['fields'][string]][]; data: Data; icons: string[] } | null>(null);
  protected readonly versions = signal<Version[]>([]);
  protected readonly errors = signal<Record<string, string>>({});
  protected readonly dirty = signal(false);
  protected readonly busy = signal(false);
  protected readonly message = signal('');
  protected readonly failed = signal(false);
  protected readonly loadError = signal('');

  constructor() {
    effect(() => {
      const key = this.key();
      untracked(() => void this.load(key));
    });
  }

  private async load(key: string): Promise<void> {
    this.view.set(null);
    this.versions.set([]);
    this.errors.set({});
    this.message.set('');
    this.loadError.set('');
    try {
      this.schema ??= await this.api.schema();
      const content = await this.api.content(key);
      if (key !== this.key()) return; // a newer section was chosen meanwhile
      this.show(content, this.session.drafts.get(key));
      await this.loadVersions(key);
    } catch (error) {
      if (key === this.key()) this.loadError.set(errorText(error));
    }
  }

  private show(content: Content, draft?: Data): void {
    const section = this.schema!.sections[content.key];
    if (!section) throw new Error('Unknown section');
    this.view.set({ key: content.key, section, fields: Object.entries(section.fields), data: draft ?? content.data, icons: this.schema!.icons });
    this.dirty.set(!!draft);
  }

  private async loadVersions(key: string): Promise<void> {
    const { versions } = await this.api.versions(key);
    if (key === this.key()) this.versions.set(versions);
  }

  protected edited(): void {
    const v = this.view();
    if (!v) return;
    this.session.drafts.set(v.key, v.data);
    this.dirty.set(true);
    this.message.set('');
  }

  protected async publish(event: Event): Promise<void> {
    event.preventDefault();
    const v = this.view();
    if (v && this.dirty()) await this.apply(v.key, () => this.api.publish(v.key, v.data), 'Published. The website shows the change when it is next loaded.');
  }

  protected async discard(): Promise<void> {
    if (!(await confirmAction({ title: 'Discard changes?', text: 'Your unpublished changes to this section will be lost.', confirmText: 'Discard', danger: true }))) return;
    this.session.drafts.delete(this.key());
    await this.load(this.key());
    void notify.success('Unpublished changes discarded.');
  }

  protected async restore(id: number): Promise<void> {
    const key = this.key();
    if (await confirmAction({ title: 'Publish this earlier version?', text: 'Current content is kept in the history.', confirmText: 'Publish version' })) await this.apply(key, () => this.api.restore(key, id), 'Earlier version published.');
  }

  protected async reset(): Promise<void> {
    const key = this.key();
    if (await confirmAction({ title: 'Restore original content?', text: 'This replaces the section. Current content is kept in the history.', confirmText: 'Replace', danger: true })) await this.apply(key, () => this.api.reset(key), 'Original content restored.');
  }

  private async apply(key: string, action: () => Promise<Content>, success: string): Promise<void> {
    this.busy.set(true);
    this.errors.set({});
    this.message.set('');
    try {
      const content = await action();
      this.session.drafts.delete(key);
      if (key !== this.key()) return;
      this.show(content);
      this.failed.set(false);
      this.message.set(success);
      void notify.success(success);
      await this.loadVersions(key);
    } catch (error) {
      this.errors.set(fieldErrors(error));
      this.failed.set(true);
      this.message.set(`Nothing was saved. ${errorText(error)}`);
      void notify.error(`Nothing was saved. ${errorText(error)}`);
    } finally {
      this.busy.set(false);
    }
  }
}
