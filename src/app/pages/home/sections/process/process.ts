import { ChangeDetectionStrategy, Component } from '@angular/core';
import { RevealDirective } from '../../../../core/directives/reveal.directive';
import { ProcessStep } from '../../../../components/process-step/process-step';
import { PROCESS_STEPS } from '../../../../data/site.data';
import { NxSectionHeading } from '../../../../shared/components/section-heading/section-heading';

@Component({
  selector: 'nx-home-process',
  imports: [RevealDirective, ProcessStep, NxSectionHeading],
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `
    <section id="process" class="bg-mist-50 py-20 sm:py-28">
      <div class="nx-container">
        <div nxReveal>
          <nx-section-heading
            align="center"
            eyebrow="How we work"
            title="A process built for momentum"
            description="Six stages, visible at every step. You always know what is being built, what it costs and what comes next."
            tone="light"
          />
        </div>

        <ol class="mt-14 grid gap-10 sm:grid-cols-2 lg:grid-cols-3 lg:gap-x-8 2xl:grid-cols-6">
          @for (step of steps; track step.step; let index = $index; let last = $last) {
            <div nxReveal nxRevealDelay="{{ index * 80 }}">
              <nx-process-step [step]="step" [last]="last" />
            </div>
          }
        </ol>
      </div>
    </section>
  `,
})
export class ProcessSection {
  protected readonly steps = PROCESS_STEPS;
}
