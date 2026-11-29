import { ChangeDetectionStrategy, Component, input } from '@angular/core';
import { BRAND } from '../../../data/site.data';

/** APKnation brand mark + wordmark. */
@Component({
  selector: 'nx-logo',
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `
    <span class="flex items-center gap-2.5">
      <svg viewBox="0 0 32 32" class="h-9 w-9 shrink-0" aria-hidden="true">
        <defs>
          <linearGradient id="nx-logo-gradient" x1="0" y1="0" x2="32" y2="32" gradientUnits="userSpaceOnUse">
            <stop stop-color="#5a86ff" />
            <stop offset="1" stop-color="#7c5cff" />
          </linearGradient>
        </defs>
        <rect x="0.5" y="0.5" width="31" height="31" rx="9.5" fill="url(#nx-logo-gradient)" />
        <path
          d="M9.5 23 16 9 22.5 23"
          stroke="#fff"
          stroke-width="2.6"
          stroke-linecap="round"
          stroke-linejoin="round"
          fill="none"
        />
        <path d="M12.2 17.4h7.6" stroke="#fff" stroke-width="2.6" stroke-linecap="round" />
      </svg>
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
  /** `dark` = for dark surfaces (white wordmark). */
  readonly tone = input<'dark' | 'light'>('dark');
  readonly showWordmark = input(true);
}
