import { ChangeDetectionStrategy, Component } from '@angular/core';
import { RouterLink } from '@angular/router';
import { LinkDirective } from '../../../../core/directives/button.directive';
import { RevealDirective } from '../../../../core/directives/reveal.directive';
import { iconByName } from '../../../../core/icons';
import { NxIcon } from '../../../../shared/components/nx-icon/nx-icon';
import { NxSectionHeading } from '../../../../shared/components/section-heading/section-heading';
import { NxTechVisual } from '../../../../shared/components/tech-visual/tech-visual';
import { HOME } from '../../../../data/page-content.data';

@Component({
  selector: 'nx-home-intro',
  imports: [RouterLink, LinkDirective, RevealDirective, NxIcon, NxSectionHeading, NxTechVisual],
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `
    <section class="relative bg-white py-12 sm:py-16">
      <div class="nx-container">
        <div class="grid items-center gap-14 lg:grid-cols-2 lg:gap-20">
          <div nxReveal>
            <nx-section-heading
              [title]="t.title"
              tone="light"
              [description]="t.description"
            />

            <p class="mt-5 text-[0.92rem] leading-relaxed text-mist-600">
              {{ t.body }}
            </p>

            <ul class="mt-8 space-y-5">
              @for (item of highlights; track item.title) {
                <li class="flex gap-4">
                  <span
                    class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-brand-600 ring-1 ring-brand-100"
                  >
                    <nx-icon [name]="icon(item.icon)" [size]="17" />
                  </span>
                  <div class="min-w-0">
                    <p class="text-sm font-semibold text-ink-950">{{ item.title }}</p>
                    <p class="mt-1 text-sm leading-relaxed text-mist-600">{{ item.text }}</p>
                  </div>
                </li>
              }
            </ul>

            <a nxLink routerLink="/about" class="mt-9 inline-flex text-sm">
              {{ t.linkLabel }}
              <nx-icon name="arrowRight" [size]="15" />
            </a>
          </div>

          <div class="relative" nxReveal="right" nxRevealDelay="140">
            <div class="overflow-hidden rounded-[1.5rem] border border-mist-200 bg-white shadow-[0_40px_90px_-60px_rgba(7,11,22,0.55)]">
              <nx-tech-visual variant="network" tone="light" accent="iris" />
            </div>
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
