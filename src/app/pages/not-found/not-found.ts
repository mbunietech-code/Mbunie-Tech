import { ChangeDetectionStrategy, Component } from '@angular/core';
import { RouterLink } from '@angular/router';
import { ButtonDirective } from '../../core/directives/button.directive';
import { NxIcon } from '../../shared/components/nx-icon/nx-icon';
import { NOT_FOUND } from '../../data/page-content.data';

@Component({
  selector: 'nx-not-found-page',
  imports: [RouterLink, ButtonDirective, NxIcon],
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `
    <section class="relative overflow-hidden bg-ink-950 nx-photo-bg">

      <div class="nx-container relative py-20 text-center sm:py-24">
        <p class="text-brand-400 nx-rise mt-6 text-center font-display text-[7rem] font-semibold leading-none tracking-[-0.06em] sm:text-[10rem]" style="--nx-delay: 80ms">
          404
        </p>
        <h1 class="nx-h2 mx-auto mt-6 max-w-2xl text-white nx-rise" style="--nx-delay: 140ms">
          {{ t.title }}
        </h1>
        <p class="nx-lede mx-auto mt-5 max-w-lg text-center text-mist-400 nx-rise" style="--nx-delay: 200ms">
          {{ t.description }}
        </p>

        <div class="mt-9 flex flex-col items-center justify-center gap-3 sm:flex-row nx-rise" style="--nx-delay: 260ms">
          <a nxButton="primary" routerLink="/">
            Back to homepage
            <nx-icon name="arrowRight" [size]="17" />
          </a>
          <a nxButton="ghost-dark" routerLink="/products">Browse products</a>
        </div>
      </div>
    </section>
  `,
})
export class NotFoundPage {
  protected readonly t = NOT_FOUND;
}
