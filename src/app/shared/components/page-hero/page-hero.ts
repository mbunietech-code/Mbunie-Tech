import { ChangeDetectionStrategy, Component, input } from '@angular/core';

/**
 * Shared header for inner pages — dark surface, drifting grid, soft glow.
 * Keeps every secondary page visually consistent.
 */
@Component({
  selector: 'nx-page-hero',
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `
    <section class="relative overflow-hidden border-b border-white/10 bg-ink-950">
      <div class="absolute inset-0 nx-grid-bg opacity-60"></div>
      <div
        class="nx-glow nx-glow--brand -top-40 right-[-10%] h-[26rem] w-[26rem]"
        aria-hidden="true"
      ></div>
      <div class="nx-glow nx-glow--iris -bottom-52 left-[-8%] h-[24rem] w-[24rem]" aria-hidden="true"></div>

      <div class="nx-container relative pb-16 pt-32 sm:pb-20 sm:pt-40">
        @if (eyebrow()) {
          <p class="nx-eyebrow nx-rise">{{ eyebrow() }}</p>
        }
        <h1 class="nx-h1 mt-5 max-w-4xl text-white nx-rise" style="--nx-delay: 80ms">{{ title() }}</h1>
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
  readonly eyebrow = input('');
  readonly title = input.required<string>();
  readonly description = input('');
}
