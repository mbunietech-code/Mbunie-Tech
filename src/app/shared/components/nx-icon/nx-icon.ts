import { ChangeDetectionStrategy, Component, computed, input } from '@angular/core';
import { LucideDynamicIcon, type LucideIcon } from '@lucide/angular';
import { ICONS, type IconName } from '../../../core/icons';

/**
 * Thin wrapper around Lucide's dynamic icon so components only import
 * `NxIcon`. Accepts either a built-in icon name (`name="arrowRight"`) or a
 * Lucide component reference coming from data (`[name]="service.icon"`).
 * Colour is inherited from the host element; size comes from `size`.
 */
@Component({
  selector: 'nx-icon',
  imports: [LucideDynamicIcon],
  changeDetection: ChangeDetectionStrategy.OnPush,
  host: { class: 'nx-icon', '[class.nx-icon--filled]': 'filled()' },
  template: `
    <svg [lucideIcon]="icon()" [size]="size()" [strokeWidth]="strokeWidth()" [title]="title()" />
  `,
})
export class NxIcon {
  readonly name = input.required<IconName | LucideIcon>();
  readonly size = input<number | string>(20);
  readonly strokeWidth = input<number | string>(1.75);
  /** Render the glyph as a solid shape (stars, badges). */
  readonly filled = input(false);
  /** Only set when the icon itself carries meaning. */
  readonly title = input<string | null>(null);

  protected readonly icon = computed(() => {
    const value = this.name();
    return typeof value === 'string' ? ICONS[value] : value;
  });
}
