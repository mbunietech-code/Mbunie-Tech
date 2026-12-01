import { ChangeDetectionStrategy, Component, input } from '@angular/core';
import { CountUpDirective } from '../../core/directives/count-up.directive';
import type { Stat } from '../../models/site.model';

/** Animated statistic. */
@Component({
  selector: 'nx-stat-card',
  imports: [CountUpDirective],
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `
    <div class="lg:border-l lg:border-white/25 lg:pl-8 lg:first:border-l-0 lg:first:pl-0">
      <p class="font-display text-3xl font-semibold tracking-tight text-white sm:text-5xl">
        <span
          [nxCountUp]="stat().value"
          [nxCountSuffix]="stat().suffix ?? ''"
          [nxCountDuration]="1600"
          >0</span
        >
      </p>
      <p class="mt-2 text-[0.78rem] font-medium text-mist-100 sm:text-sm">{{ stat().label }}</p>
      <p class="mt-1 text-[0.68rem] leading-snug text-mist-200 sm:text-xs">{{ stat().hint }}</p>
    </div>
  `,
})
export class StatCard {
  readonly stat = input.required<Stat>();
}
