import { ChangeDetectionStrategy, Component } from '@angular/core';
import { RevealDirective } from '../../../../core/directives/reveal.directive';
import { ProcessStep } from '../../../../components/process-step/process-step';
import { PROCESS_STEPS } from '../../../../data/site.data';
import { NxSectionHeading } from '../../../../shared/components/section-heading/section-heading';
import { HOME } from '../../../../data/page-content.data';

@Component({
  selector: 'nx-home-process',
  imports: [RevealDirective, ProcessStep, NxSectionHeading],
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `
    <section id="process" class="bg-mist-50 py-12 sm:py-16">
      <div class="nx-container">
        <div nxReveal>
          <nx-section-heading
            align="center"
            [title]="t.title"
            [description]="t.description"
            tone="light"
          />
        </div>

        <ol class="mt-8 grid grid-cols-2 gap-x-5 gap-y-7 sm:gap-y-8 lg:grid-cols-3 lg:gap-x-8 2xl:grid-cols-6">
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
  protected readonly t = HOME.process;
  protected readonly steps = PROCESS_STEPS;
}
