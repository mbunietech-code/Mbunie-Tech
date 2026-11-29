import { ChangeDetectionStrategy, Component, input } from '@angular/core';
import { RouterLink } from '@angular/router';
import { ButtonDirective } from '../../../core/directives/button.directive';
import { NxIcon } from '../nx-icon/nx-icon';

/** Final conversion block used at the end of most pages. */
@Component({
  selector: 'nx-cta-band',
  imports: [RouterLink, ButtonDirective, NxIcon],
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `
    <section class="relative overflow-hidden bg-ink-950">
      <div class="absolute inset-0 nx-grid-bg opacity-50" aria-hidden="true"></div>
      <div class="nx-glow nx-glow--brand left-1/2 top-[-45%] h-[30rem] w-[30rem] -translate-x-1/2" aria-hidden="true"></div>

      <div class="nx-container relative py-20 sm:py-28">
        <div class="nx-card-dark relative overflow-hidden rounded-[2rem] px-6 py-14 text-center sm:px-12 sm:py-16">
          <p class="nx-eyebrow nx-eyebrow--plain justify-center">{{ eyebrow() }}</p>
          <h2 class="nx-h2 mx-auto mt-5 max-w-3xl text-white">{{ title() }}</h2>
          <p class="nx-lede mx-auto mt-5 max-w-2xl text-mist-400">{{ description() }}</p>

          <div class="mt-9 flex flex-col items-center justify-center gap-3 sm:flex-row">
            @if (primaryHref()) {
              <a nxButton="primary" [href]="primaryHref()" class="w-full sm:w-auto">
                {{ primaryLabel() }}
                <nx-icon name="arrowRight" [size]="17" />
              </a>
            } @else {
              <a nxButton="primary" routerLink="/contact" class="w-full sm:w-auto">
                {{ primaryLabel() }}
                <nx-icon name="arrowRight" [size]="17" />
              </a>
            }
            <a nxButton="ghost-dark" routerLink="/projects" class="w-full sm:w-auto">
              {{ secondaryLabel() }}
            </a>
          </div>
        </div>
      </div>
    </section>
  `,
})
export class NxCtaBand {
  readonly eyebrow = input('Start a conversation');
  readonly title = input.required<string>();
  readonly description = input('');
  readonly primaryLabel = input('Get in touch');
  readonly secondaryLabel = input('View our work');
  /** When set, the primary button becomes a plain link (e.g. mailto:). */
  readonly primaryHref = input('');
}
