import { ChangeDetectionStrategy, Component } from '@angular/core';
import { RouterLink } from '@angular/router';
import { LinkDirective } from '../../../../core/directives/button.directive';
import { RevealDirective } from '../../../../core/directives/reveal.directive';
import { ICONS } from '../../../../core/icons';
import { NxIcon } from '../../../../shared/components/nx-icon/nx-icon';
import { NxSectionHeading } from '../../../../shared/components/section-heading/section-heading';
import { NxTechVisual } from '../../../../shared/components/tech-visual/tech-visual';

@Component({
  selector: 'nx-home-intro',
  imports: [RouterLink, LinkDirective, RevealDirective, NxIcon, NxSectionHeading, NxTechVisual],
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `
    <section class="relative bg-white py-20 sm:py-28">
      <div class="nx-container">
        <div class="grid items-center gap-14 lg:grid-cols-2 lg:gap-20">
          <div nxReveal>
            <nx-section-heading
              eyebrow="Who we are"
              title="Engineering partners, not vendors"
              tone="light"
              description="Nexora has been shipping production software since 2014 — from first prototype to the systems that run a business."
            />

            <p class="mt-6 text-[0.97rem] leading-relaxed text-mist-600">
              We work as one team with yours: product designers, staff engineers and platform
              specialists who stay on the engagement from discovery to hand-over. Small senior
              teams, short feedback loops, and decisions you can trace back to a reason.
            </p>

            <ul class="mt-8 space-y-5">
              @for (item of highlights; track item.title) {
                <li class="flex gap-4">
                  <span
                    class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-brand-600 ring-1 ring-brand-100"
                  >
                    <nx-icon [name]="item.icon" [size]="17" />
                  </span>
                  <div class="min-w-0">
                    <p class="text-sm font-semibold text-ink-950">{{ item.title }}</p>
                    <p class="mt-1 text-sm leading-relaxed text-mist-600">{{ item.text }}</p>
                  </div>
                </li>
              }
            </ul>

            <a nxLink routerLink="/about" class="mt-9 inline-flex text-sm">
              More about Nexora
              <nx-icon name="arrowRight" [size]="15" />
            </a>
          </div>

          <div class="relative" nxReveal="right" nxRevealDelay="140">
            <div class="overflow-hidden rounded-[1.5rem] border border-mist-200 bg-white shadow-[0_40px_90px_-60px_rgba(7,11,22,0.55)]">
              <nx-tech-visual variant="network" tone="light" accent="iris" />
            </div>

            <div
              class="nx-float absolute -bottom-6 left-4 rounded-xl border border-mist-200 bg-white px-5 py-4 shadow-[0_24px_50px_-30px_rgba(7,11,22,0.55)] sm:left-8"
            >
              <p class="text-[0.65rem] font-medium uppercase tracking-[0.16em] text-mist-500">
                Client satisfaction
              </p>
              <p class="mt-1 font-display text-2xl font-semibold tracking-tight text-ink-950">98%</p>
            </div>
          </div>
        </div>
      </div>
    </section>
  `,
})
export class IntroSection {
  protected readonly highlights = [
    {
      icon: ICONS.users,
      title: 'Senior teams, end to end',
      text: 'The people who scope your project are the people who build it — no hand-off to a junior bench.',
    },
    {
      icon: ICONS.gitBranch,
      title: 'Delivery you can watch',
      text: 'Weekly demos, an open board and a preview environment for every branch you approve.',
    },
    {
      icon: ICONS.shield,
      title: 'Built to be handed over',
      text: 'Tests, documentation and runbooks are part of the definition of done, not an afterthought.',
    },
  ];
}
