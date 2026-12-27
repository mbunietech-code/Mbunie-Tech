import { ChangeDetectionStrategy, Component, ElementRef, inject, input, output, signal } from '@angular/core';
import type { Role } from './admin-api';

let nextId = 0;

/** Dropdown that picks several roles and saves them in one go. */
@Component({
  selector: 'nx-role-select',
  changeDetection: ChangeDetectionStrategy.OnPush,
  host: {
    class: 'relative block w-full sm:max-w-md',
    '(document:click)': 'outside($event)',
    '(keydown.escape)': 'close()',
  },
  template: `
    <button type="button" class="nx-field flex items-center justify-between gap-3 text-left"
            aria-haspopup="true" [attr.aria-expanded]="open()" [attr.aria-controls]="id"
            [attr.aria-label]="'Roles: ' + summary()" (click)="toggle()">
      <span class="min-w-0 truncate">{{ summary() }}</span>
      <svg class="h-4 w-4 shrink-0 transition-transform" [class.rotate-180]="open()" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m6 9 6 6 6-6" /></svg>
    </button>

    @if (open()) {
      <div [id]="id" class="absolute left-0 right-0 z-20 mt-1 rounded-md border border-mist-200 bg-white shadow-lg">
        <ul class="max-h-64 overflow-y-auto py-1" role="group" aria-label="Roles">
          @for (role of roles(); track role.id) {
            <li>
              <label class="flex cursor-pointer items-center gap-3 px-3 py-2 hover:bg-mist-50" [class.bg-brand-50]="draft().has(role.id)">
                <input type="checkbox" class="h-4 w-4 accent-brand-600" [checked]="draft().has(role.id)" (change)="pick(role.id)" />
                <span [class.font-bold]="draft().has(role.id)">{{ role.name }}</span>
              </label>
            </li>
          }
        </ul>
        <div class="flex items-center justify-between gap-2 border-t border-mist-200 p-2">
          <span class="pl-1 text-xs text-mist-600">{{ draft().size }} selected</span>
          <span class="flex gap-2">
            <button type="button" class="nx-btn nx-btn--sm nx-btn--ghost-light" (click)="close()">Cancel</button>
            <button type="button" class="nx-btn nx-btn--sm nx-btn--primary" (click)="save()">Save</button>
          </span>
        </div>
      </div>
    }
  `,
})
export class NxRoleSelect {
  readonly roles = input.required<Role[]>();
  readonly selected = input.required<Role[]>();
  readonly saved = output<number[]>();

  private readonly host = inject<ElementRef<HTMLElement>>(ElementRef);
  protected readonly id = `role-select-${nextId++}`;
  protected readonly open = signal(false);
  protected readonly draft = signal<ReadonlySet<number>>(new Set());

  protected summary(): string {
    return this.selected().map((r) => r.name).join(', ') || 'Select roles';
  }

  protected toggle(): void {
    if (this.open()) return this.close();
    this.draft.set(new Set(this.selected().map((r) => r.id)));
    this.open.set(true);
  }

  protected close(): void {
    this.open.set(false);
  }

  protected pick(id: number): void {
    const next = new Set(this.draft());
    if (!next.delete(id)) next.add(id);
    this.draft.set(next);
  }

  protected save(): void {
    this.close();
    this.saved.emit([...this.draft()]);
  }

  protected outside(event: Event): void {
    // composedPath still holds the host when the clicked node was re-rendered.
    if (!event.composedPath().includes(this.host.nativeElement)) this.close();
  }
}
