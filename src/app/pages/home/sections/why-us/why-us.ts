import { ChangeDetectionStrategy, Component } from '@angular/core';
import { RouterLink } from '@angular/router';
import { ButtonDirective } from '../../../../core/directives/button.directive';
import { RevealDirective } from '../../../../core/directives/reveal.directive';
import { WHY_US } from '../../../../data/site.data';
import { NxIcon } from '../../../../shared/components/nx-icon/nx-icon';
import { NxSectionHeading } from '../../../../shared/components/section-heading/section-heading';

@Component({
  selector: 'nx-why-us',
  imports: [RouterLink, ButtonDirective, RevealDirective, NxIcon, NxSectionHeading],
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `
    <section class="bg-white py-20 sm:py-28">
      <div class="nx-container">
        <div class="grid gap-14 lg:grid-cols-12 lg:gap-16">
          <div class="lg:col-span-5" nxReveal>
            <div class="lg:sticky lg:top-28">
              <nx-section-heading
                eyebrow="Why choose us"
                title="Why teams choose Nexora"
                tone="light"
                description="Clients stay with us because the work holds up — technically, visually and commercially."
              />
              <a nxButton="primary" routerLink="/contact" class="mt-8">
                Talk to our team
                <nx-icon name="arrowRight" [size]="17" />
              </a>
            </div>
          </div>

          <ul class="lg:col-span-7">
            @for (item of values; track item.title; let index = $index) {
              <li
                class="border-t border-mist-200 py-7 first:border-t-0 first:pt-0"
                nxReveal="up"
                nxRevealDelay="{{ index * 90 }}"
              >
                <div class="flex gap-5">
                  <span
                    class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-brand-500 to-iris-500 text-white shadow-[0_16px_30px_-18px_rgba(47,107,255,0.9)]"
                  >
                    <nx-icon [name]="item.icon" [size]="20" />
                  </span>
                  <div class="min-w-0">
                    <h3 class="nx-h4 text-ink-950">{{ item.title }}</h3>
                    <p class="mt-2 text-[0.95rem] leading-relaxed text-mist-600">
                      {{ item.description }}
                    </p>
                  </div>
                </div>
              </li>
            }
          </ul>
        </div>
      </div>
    </section>
  `,
})
export class WhyUsSection {
  protected readonly values = WHY_US;
}
