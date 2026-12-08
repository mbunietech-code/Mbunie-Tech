import { ChangeDetectionStrategy, Component, input } from '@angular/core';

/**
 * Shared header for inner pages, dark surface, plain dark surface.
 * Keeps every secondary page visually consistent.
 */
@Component({
  selector: 'nx-page-hero',
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `
    <section class="relative overflow-hidden border-b border-white/10 bg-ink-950 nx-photo-bg">

      <div class="nx-container relative pb-8 pt-24 sm:pb-8 sm:pt-28">
        <h1 class="nx-h1 max-w-4xl text-white nx-rise" style="--nx-delay: 80ms">{{ title() }}</h1>
        @if (description()) {
          <p class="nx-lede mt-6 max-w-2xl text-mist-400 nx-rise" style="--nx-delay: 160ms">
            {{ description() }}
          </p>
        }
        <ng-content />
      </div>
    </section>
  `,
})
export class NxPageHero {
  readonly title = input.required<string>();
  readonly description = input('');
}
