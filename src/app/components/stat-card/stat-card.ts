import { ChangeDetectionStrategy, Component, input } from '@angular/core';
import { CountUpDirective } from '../../core/directives/count-up.directive';
import type { Stat } from '../../models/site.model';

/** Animated statistic. */
@Component({
  selector: 'nx-stat-card',
  imports: [CountUpDirective],
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `
    <div class="lg:border-l lg:border-white/10 lg:pl-8 lg:first:border-l-0 lg:first:pl-0">
      <p class="font-display text-4xl font-semibold tracking-tight text-white sm:text-5xl">
        <span
          [nxCountUp]="stat().value"
          [nxCountSuffix]="stat().suffix ?? ''"
          [nxCountDuration]="1600"
          >0</span
        >
      </p>
      <p class="mt-3 text-sm font-medium text-mist-300">{{ stat().label }}</p>
      <p class="mt-1 text-xs text-mist-500">{{ stat().hint }}</p>
    </div>
  `,
})
export class StatCard {
  readonly stat = input.required<Stat>();
}
