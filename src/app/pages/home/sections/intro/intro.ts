import { ChangeDetectionStrategy, Component } from '@angular/core';
import { RouterLink } from '@angular/router';
import { ButtonDirective } from '../../../../core/directives/button.directive';
import { RevealDirective } from '../../../../core/directives/reveal.directive';
import { iconByName } from '../../../../core/icons';
import { NxIcon } from '../../../../shared/components/nx-icon/nx-icon';
import { HOME } from '../../../../data/page-content.data';

/** "Who we are": narrow heading column with the cyan dash, copy and pillars to the right. */
@Component({
  selector: 'nx-home-intro',
  imports: [RouterLink, ButtonDirective, RevealDirective, NxIcon],
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `
    <section class="relative bg-ink-950 nx-photo-bg nx-photo-bg--melt py-10 sm:py-14">
      <div class="nx-container">
        <div class="grid gap-10 lg:grid-cols-12 lg:gap-16">
          <div class="lg:col-span-4" nxReveal>
            <h2 class="nx-h2 text-white">{{ t.title }}</h2>
          </div>

          <div class="lg:col-span-8" nxReveal nxRevealDelay="100">
            <p class="text-lg font-semibold leading-relaxed text-white">{{ t.description }}</p>
            <p class="mt-4 max-w-2xl leading-relaxed text-mist-300">{{ t.body }}</p>

            <ul class="nx-equal mt-8 grid gap-px overflow-hidden rounded-lg border border-white/10 bg-white/10 md:grid-cols-3">
              @for (item of highlights; track item.title) {
                <li class="group bg-ink-950 p-6 transition-colors duration-300 hover:bg-ink-900">
                  <span
                    class="flex h-11 w-11 items-center justify-center rounded-lg border border-brand-400/40 text-brand-400 transition-colors duration-300 group-hover:bg-brand-400 group-hover:text-ink-950"
                  >
                    <nx-icon [name]="icon(item.icon)" [size]="20" />
                  </span>
                  <h3 class="nx-h4 nx-clamp-title mt-5 text-white">{{ item.title }}</h3>
                  <p class="nx-clamp mt-2 text-sm leading-relaxed text-mist-400 [--lines:5]" [title]="item.text">{{ item.text }}</p>
                </li>
              }
            </ul>

            <a nxButton="outline" routerLink="/about" class="mt-10">
              {{ t.linkLabel }}
              <nx-icon name="arrowRight" [size]="16" />
            </a>
          </div>
        </div>
      </div>
    </section>
  `,
})
export class IntroSection {
  protected readonly t = HOME.intro;
  protected readonly highlights = HOME.intro.highlights;
  protected readonly icon = iconByName;
}
