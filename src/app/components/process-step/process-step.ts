import { ChangeDetectionStrategy, Component, input } from '@angular/core';
import { NxIcon } from '../../shared/components/nx-icon/nx-icon';
import type { ProcessStep as ProcessStepData } from '../../models/site.model';

/** One step of the delivery process. */
@Component({
  selector: 'nx-process-step',
  imports: [NxIcon],
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `
    <li class="group relative">
      <div class="flex items-center gap-3">
        <span
          class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl border border-ink-950/10 bg-white text-brand-600 shadow-[0_10px_24px_-18px_rgba(7,11,22,0.9)] transition-all duration-500 group-hover:border-brand-500 group-hover:bg-brand-500 group-hover:text-white sm:h-11 sm:w-11"
        >
          <nx-icon [name]="step().icon" [size]="18" />
        </span>
        @if (!last()) {
          <span class="hidden h-px flex-1 bg-ink-950/10 2xl:block" aria-hidden="true"></span>
        }
      </div>

      <p class="mt-3 text-[0.65rem] font-semibold uppercase tracking-[0.14em] text-brand-600 sm:mt-5 sm:text-xs">
        {{ step().step }}
      </p>
      <h3 class="nx-h4 nx-clamp-title mt-1.5 text-[0.9rem] text-ink-950 sm:mt-2 sm:text-[1.05rem]">{{ step().title }}</h3>
      <p [title]="step().description" class="nx-clamp [--lines:5] mt-1.5 text-[0.74rem] leading-snug text-mist-600 sm:mt-2 sm:text-sm">
        {{ step().description }}
      </p>
    </li>
  `,
})
export class ProcessStep {
  readonly step = input.required<ProcessStepData>();
  readonly last = input(false);
}
