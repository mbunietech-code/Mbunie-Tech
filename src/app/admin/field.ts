import { confirmAction, notify } from '../core/alerts';
import { ChangeDetectionStrategy, Component, inject, input, output, signal } from '@angular/core';
import { NxIcon } from '../shared/components/nx-icon/nx-icon';
import { AdminApi, errorText, type Data, type Field } from './admin-api';

/** A new, empty value for a field, used when adding list entries. */
export function blank(field: Field): unknown {
  switch (field.type) {
    case 'group': return Object.fromEntries(Object.entries(field.fields ?? {}).map(([k, f]) => [k, blank(f)]));
    case 'list':
    case 'strings': return [];
    case 'toggle': return false;
    case 'number': return field.min ?? 0;
    case 'select': return Object.keys(field.options ?? {})[0] ?? '';
    case 'icon': return 'star';
    default: return '';
  }
}

/**
 * Draws one schema field, recursing into groups and lists. It edits `parent[name]`
 * in place and reports `changed`, so the page keeps a single working copy.
 */
@Component({
  selector: 'nx-admin-field',
  host: { class: 'block' },
  imports: [NxIcon],
  changeDetection: ChangeDetectionStrategy.Eager,
  template: `
    @let f = field();
    @switch (f.type) {
      @case ('group') {
        <fieldset class="adm-card min-w-0 p-4 sm:p-5">
          <legend class="adm-section-title px-1">{{ f.label }}</legend>
          <div class="space-y-4">
            @for (child of children(); track child[0]) {
              <nx-admin-field [field]="child[1]" [parent]="object()" [name]="child[0]" [path]="path() + '.' + child[0]" [errors]="errors()" [icons]="icons()" (changed)="changed.emit()" />
            }
          </div>
        </fieldset>
      }
      @case ('list') {
        <fieldset class="min-w-0 rounded-lg border border-mist-200 bg-mist-100/60 p-3 sm:p-4">
          <legend class="adm-section-title px-1">{{ f.label }} ({{ items().length }})</legend>
          <ul class="space-y-2">
            @for (item of items(); track item; let i = $index; let last = $last) {
              <li class="rounded-lg border bg-white shadow-sm" [class.border-danger]="hasError(i)" [class.border-mist-200]="!hasError(i)">
                <div class="flex items-center gap-1 p-2">
                  <button type="button" class="flex min-h-10 min-w-0 flex-1 items-center gap-3 rounded px-2 text-left text-sm font-bold hover:bg-mist-50" (click)="toggleOpen(item)" [attr.aria-expanded]="isOpen(item) || hasError(i)">
                    <span class="flex h-6 w-6 flex-none items-center justify-center rounded bg-mist-100 text-xs text-mist-700">{{ i + 1 }}</span>
                    <span class="truncate">{{ heading(item, i) }}</span>
                    <nx-icon class="ml-auto flex-none text-mist-500" [name]="isOpen(item) || hasError(i) ? 'chevronDown' : 'chevronRight'" [size]="16" />
                  </button>
                  <button type="button" class="adm-iconbtn" [disabled]="i === 0" (click)="move(i, -1)" aria-label="Move up" title="Move up">↑</button>
                  <button type="button" class="adm-iconbtn" [disabled]="last" (click)="move(i, 1)" aria-label="Move down" title="Move down">↓</button>
                  <button type="button" class="adm-linkbtn adm-linkbtn--danger" (click)="remove(i)">Remove</button>
                </div>
                @if (isOpen(item) || hasError(i)) {
                  <div class="space-y-4 border-t border-mist-200 bg-mist-50/50 p-4">
                    @for (child of children(); track child[0]) {
                      <nx-admin-field [field]="child[1]" [parent]="item" [name]="child[0]" [path]="path() + '.' + i + '.' + child[0]" [errors]="errors()" [icons]="icons()" (changed)="changed.emit()" />
                    }
                  </div>
                }
              </li>
            }
          </ul>
          <button type="button" class="nx-btn nx-btn--sm nx-btn--primary mt-3" (click)="add()">
            <nx-icon name="plus" [size]="15" /> Add {{ f.item }}
          </button>
        </fieldset>
      }
      @case ('toggle') {
        <label class="flex min-h-11 cursor-pointer items-center gap-3 text-sm font-bold">
          <input type="checkbox" class="adm-switch" role="switch" [checked]="!!value()" (change)="set($any($event.target).checked)" />
          {{ f.label }}
        </label>
      }
      @default {
        <div>
          <label class="nx-label" [for]="path()">{{ f.label }}@if (f.required) {<span class="text-danger"> *</span>}</label>
          @switch (f.type) {
            @case ('textarea') {
              <textarea class="nx-field !min-h-24" [id]="path()" [value]="text()" (input)="set($any($event.target).value)" [attr.aria-invalid]="!!error()"></textarea>
            }
            @case ('strings') {
              <textarea class="nx-field !min-h-24" [id]="path()" [value]="lines()" (change)="setLines($any($event.target).value)" [attr.aria-invalid]="!!error()"></textarea>
            }
            @case ('select') {
              <select class="nx-field" [id]="path()" (change)="set($any($event.target).value)">
                @for (option of options(); track option[0]) { <option [value]="option[0]" [selected]="option[0] === value()">{{ option[1] }}</option> }
              </select>
            }
            @case ('icon') {
              <select class="nx-field" [id]="path()" (change)="set($any($event.target).value)">
                @for (icon of icons(); track icon) { <option [value]="icon" [selected]="icon === value()">{{ icon }}</option> }
              </select>
            }
            @case ('number') {
              <input class="nx-field" type="number" [id]="path()" [min]="f.min ?? null" [max]="f.max ?? null" [value]="text()" (input)="setNumber($any($event.target).value)" [attr.aria-invalid]="!!error()" />
            }
            @default {
              <input class="nx-field" [type]="f.type === 'email' ? 'email' : 'text'" [id]="path()" [value]="text()" (input)="set($any($event.target).value)" [attr.aria-invalid]="!!error()" />
            }
          }
          @if (f.type === 'image') {
            <div class="mt-2 flex flex-wrap items-center gap-3">
              @if (text()) { <img [src]="text()" alt="" class="h-14 w-14 rounded-md border border-mist-200 bg-white object-cover" /> }
              <input type="file" accept="image/png,image/jpeg,image/webp" class="text-sm file:mr-3 file:cursor-pointer file:rounded-md file:border-0 file:bg-mist-100 file:px-3 file:py-2 file:text-xs file:font-bold hover:file:bg-mist-200" [disabled]="uploading()" (change)="upload($any($event.target))" [attr.aria-label]="'Upload ' + f.label" />
              @if (uploading()) { <span class="text-sm text-mist-600" role="status">Uploading…</span> }
            </div>
          }
          @if (f.help) { <p class="mt-1 text-xs text-mist-600">{{ f.help }}</p> }
          @if (f.type === 'slug') { <p class="mt-1 text-xs text-mist-600">Leave empty to create it from the name.</p> }
          @if (error() || uploadError()) { <p class="nx-field-error" role="alert">{{ error() || uploadError() }}</p> }
        </div>
      }
    }
  `,
})
export class AdminField {
  readonly field = input.required<Field>();
  readonly parent = input.required<Data>();
  readonly name = input.required<string>();
  readonly path = input.required<string>();
  readonly errors = input<Record<string, string>>({});
  readonly icons = input<string[]>([]);
  readonly changed = output<void>();

  private readonly api = inject(AdminApi);
  private readonly opened = new WeakSet<object>();
  protected readonly uploading = signal(false);
  protected readonly uploadError = signal('');

  protected value(): unknown { return this.parent()[this.name()]; }
  protected text(): string { return String(this.value() ?? ''); }
  protected lines(): string { return ((this.value() as string[] | undefined) ?? []).join('\n'); }
  protected error(): string | undefined { return this.errors()[this.path()]; }
  protected children() { return Object.entries(this.field().fields ?? {}); }
  protected options() { return Object.entries(this.field().options ?? {}); }
  protected object(): Data { return (this.parent()[this.name()] ??= blank(this.field())) as Data; }
  protected items(): Data[] { return (this.parent()[this.name()] ??= []) as Data[]; }

  protected set(value: unknown): void { this.parent()[this.name()] = value; this.changed.emit(); }
  protected setNumber(raw: string): void { this.set(raw === '' ? '' : Number(raw)); }
  protected setLines(raw: string): void { this.set(raw.split('\n').map((l) => l.trim()).filter(Boolean)); }

  protected heading(item: Data, index: number): string {
    return String(item[this.field().title ?? ''] || `New ${this.field().item} ${index + 1}`);
  }
  protected hasError(index: number): boolean {
    const prefix = `${this.path()}.${index}.`;
    return Object.keys(this.errors()).some((key) => key.startsWith(prefix));
  }
  protected isOpen(item: object): boolean { return this.opened.has(item); }
  protected toggleOpen(item: object): void { if (!this.opened.delete(item)) this.opened.add(item); }

  protected add(): void {
    const item = blank({ ...this.field(), type: 'group' }) as Data;
    this.opened.add(item);
    this.items().push(item);
    this.changed.emit();
  }
  protected async remove(index: number): Promise<void> {
    const item = this.items()[index];
    const name = this.heading(item, index);
    if (!(await confirmAction({ title: `Remove "${name}"?`, text: 'It leaves the website when you publish.', confirmText: 'Remove', danger: true }))) return;
    // The list may have changed while the dialog was open, so look the entry up again.
    const at = this.items().indexOf(item);
    if (at < 0) return;
    this.items().splice(at, 1);
    this.changed.emit();
    void notify.success(`Removed "${name}". Publish to update the website.`);
  }
  protected move(index: number, step: number): void {
    const list = this.items();
    [list[index], list[index + step]] = [list[index + step], list[index]];
    this.changed.emit();
  }

  protected async upload(element: HTMLInputElement): Promise<void> {
    const file = element.files?.[0];
    if (!file) return;
    this.uploadError.set('');
    if (file.size > 3 * 1024 * 1024) { this.uploadError.set('The picture must be 3 MB or smaller.'); element.value = ''; return; }
    this.uploading.set(true);
    try { this.set((await this.api.upload(file)).url); void notify.success('Picture uploaded. Publish to use it on the website.'); }
    catch (error) { this.uploadError.set(errorText(error)); void notify.error(`Upload failed. ${errorText(error)}`); }
    finally { this.uploading.set(false); element.value = ''; }
  }
}
