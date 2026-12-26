import { ChangeDetectionStrategy, Component, input } from '@angular/core';
import { NxIcon } from '../nx-icon/nx-icon';

/**
 * Two-column frame for the sign-in and registration pages: context on the navy
 * side, the projected form on a white panel.
 */
@Component({
  selector: 'nx-auth-shell',
  imports: [NxIcon],
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `
    <section class="nx-photo-bg nx-photo-bg--still border-b border-white/10 bg-ink-950 pb-14 pt-24 sm:pt-32 lg:pb-20">
      <div class="nx-container grid items-start gap-10 lg:grid-cols-[1fr_minmax(0,34rem)] lg:gap-16">
        <div class="nx-rise lg:sticky lg:top-32">
          <h1 class="nx-h1 text-white">{{ title() }}</h1>
          <p class="nx-lede mt-5 max-w-md text-mist-200">{{ description() }}</p>
          <ul class="mt-9 hidden max-w-md lg:block">
            @for (point of points(); track point) {
              <li class="nx-auth-point border-white/10 text-white">
                <span class="nx-auth-tick text-brand-400"><nx-icon name="check" [size]="14" /></span>
                <span>{{ point }}</span>
              </li>
            }
          </ul>
        </div>
        <div class="nx-auth-panel nx-rise mx-auto w-full max-w-xl" style="--nx-delay: 100ms">
          <ng-content />
        </div>
      </div>
    </section>
  `,
})
export class NxAuthShell {
  readonly title = input.required<string>();
  readonly description = input.required<string>();
  readonly points = input<string[]>([]);
}
