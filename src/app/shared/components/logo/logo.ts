import { ChangeDetectionStrategy, Component, input } from '@angular/core';
import { BRAND } from '../../../data/site.data';

/** MbunieTech brand mark + wordmark. */
@Component({
  selector: 'nx-logo',
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `
    <span class="flex items-center gap-2.5">
      <img
        [src]="logo"
        width="40"
        height="40"
        class="h-10 w-10 shrink-0 rounded-lg"
        [alt]="showWordmark() ? '' : brand"
      />
      @if (showWordmark()) {
        <span
          class="font-display text-[1.35rem] font-semibold tracking-[-0.04em]"
          [class.text-white]="tone() === 'dark'"
          [class.text-ink-950]="tone() === 'light'"
        >
          {{ brand }}
        </span>
      }
    </span>
  `,
})
export class NxLogo {
  readonly brand = BRAND.name;
  readonly logo = BRAND.logo;
  /** `dark` = for dark surfaces (white wordmark). */
  readonly tone = input<'dark' | 'light'>('dark');
  readonly showWordmark = input(true);
}
