import { ChangeDetectionStrategy, Component, input, output } from '@angular/core';
import { LucideSearchX } from '@lucide/angular';
import { ButtonDirective } from '../../../core/directives/button.directive';
import { NxIcon } from '../nx-icon/nx-icon';

/** Empty / no-results state with a way out. */
@Component({
  selector: 'nx-empty-state',
  imports: [ButtonDirective, NxIcon],
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `
    <div class="mx-auto max-w-md rounded-2xl border border-dashed border-mist-300 bg-white px-6 py-14 text-center">
      <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-mist-100 text-mist-600">
        <nx-icon [name]="icon" [size]="22" />
      </span>
      <h3 class="nx-h4 mt-5 text-ink-950">{{ title() }}</h3>
      <p class="mt-2 text-center text-sm leading-relaxed text-mist-600">{{ message() }}</p>
      <button type="button" nxButton="ghost-light" nxButtonSize="sm" class="mt-6" (click)="reset.emit()">
        {{ actionLabel() }}
      </button>
    </div>
  `,
})
export class NxEmptyState {
  readonly icon = LucideSearchX;
  readonly title = input('Nothing here yet');
  readonly message = input('Try a different filter.');
  readonly actionLabel = input('Back to all projects');
  /** Emitted when the visitor wants to leave the empty state. */
  readonly reset = output<void>();
}
