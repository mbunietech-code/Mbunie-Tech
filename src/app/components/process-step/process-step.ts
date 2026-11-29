import { ChangeDetectionStrategy, Component, input } from '@angular/core';
import { NxIcon } from '../../shared/components/nx-icon/nx-icon';
import type { ProcessStep as ProcessStepData } from '../../models/site.model';

/** One step of the delivery process. */
@Component({
  selector: 'nx-process-step',
  imports: [NxIcon],
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `
    <li class="group relative flex-1">
      <div class="flex items-center gap-3">
        <span
          class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl border border-ink-950/10 bg-white text-brand-600 shadow-[0_10px_24px_-18px_rgba(7,11,22,0.9)] transition-all duration-500 group-hover:border-brand-500 group-hover:bg-brand-500 group-hover:text-white"
        >
          <nx-icon [name]="step().icon" [size]="19" />
        </span>
        @if (!last()) {
          <span class="hidden h-px flex-1 bg-gradient-to-r from-brand-500/50 to-ink-950/10 2xl:block" aria-hidden="true"></span>
        }
      </div>

      <p class="mt-5 text-xs font-semibold uppercase tracking-[0.16em] text-brand-600">{{ step().step }}</p>
      <h3 class="nx-h4 mt-2 text-ink-950">{{ step().title }}</h3>
      <p class="mt-2 text-sm leading-relaxed text-mist-600">{{ step().description }}</p>
    </li>
  `,
})
export class ProcessStep {
  readonly step = input.required<ProcessStepData>();
  readonly last = input(false);
}
