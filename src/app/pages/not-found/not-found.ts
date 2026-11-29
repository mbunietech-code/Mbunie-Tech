import { ChangeDetectionStrategy, Component } from '@angular/core';
import { RouterLink } from '@angular/router';
import { ButtonDirective } from '../../core/directives/button.directive';
import { NxIcon } from '../../shared/components/nx-icon/nx-icon';

@Component({
  selector: 'nx-not-found-page',
  imports: [RouterLink, ButtonDirective, NxIcon],
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `
    <section class="relative overflow-hidden bg-ink-950">
      <div class="absolute inset-0 nx-grid-bg opacity-60" aria-hidden="true"></div>
      <div class="nx-glow nx-glow--brand left-1/2 top-[-30%] h-[30rem] w-[30rem] -translate-x-1/2" aria-hidden="true"></div>

      <div class="nx-container relative py-32 text-center sm:py-40">
        <p class="nx-eyebrow nx-eyebrow--plain justify-center nx-rise">Error 404</p>
        <p class="nx-text-gradient nx-rise mt-6 font-display text-[7rem] font-semibold leading-none tracking-[-0.06em] sm:text-[10rem]" style="--nx-delay: 80ms">
          404
        </p>
        <h1 class="nx-h2 mx-auto mt-6 max-w-2xl text-white nx-rise" style="--nx-delay: 140ms">
          This page took a different route
        </h1>
        <p class="nx-lede mx-auto mt-5 max-w-lg text-mist-400 nx-rise" style="--nx-delay: 200ms">
          The link may be outdated or the page may have moved. The homepage and all our work are
          one click away.
        </p>

        <div class="mt-9 flex flex-col items-center justify-center gap-3 sm:flex-row nx-rise" style="--nx-delay: 260ms">
          <a nxButton="primary" routerLink="/">
            Back to homepage
            <nx-icon name="arrowRight" [size]="17" />
          </a>
          <a nxButton="ghost-dark" routerLink="/projects">Browse projects</a>
        </div>
      </div>
    </section>
  `,
})
export class NotFoundPage {}
