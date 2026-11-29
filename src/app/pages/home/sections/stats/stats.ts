import { ChangeDetectionStrategy, Component } from '@angular/core';
import { RevealDirective } from '../../../../core/directives/reveal.directive';
import { StatCard } from '../../../../components/stat-card/stat-card';
import { STATS } from '../../../../data/site.data';

@Component({
  selector: 'nx-home-stats',
  imports: [RevealDirective, StatCard],
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `
    <section class="relative overflow-hidden bg-ink-900 py-10 sm:py-14">
      <div class="absolute inset-0 nx-grid-bg opacity-30" aria-hidden="true"></div>
      <div class="nx-glow nx-glow--brand right-[10%] top-[-60%] h-[24rem] w-[24rem]" aria-hidden="true"></div>

      <div class="nx-container relative">
        <div
          class="grid grid-cols-2 gap-x-5 gap-y-7 sm:gap-y-9 lg:grid-cols-4 lg:gap-x-6"
          nxReveal
        >
          @for (stat of stats; track stat.label) {
            <nx-stat-card [stat]="stat" />
          }
        </div>
      </div>
    </section>
  `,
})
export class StatsSection {
  protected readonly stats = STATS;
}
