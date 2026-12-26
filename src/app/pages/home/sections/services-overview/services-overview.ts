import { ChangeDetectionStrategy, Component } from '@angular/core';
import { RouterLink } from '@angular/router';
import { LinkDirective } from '../../../../core/directives/button.directive';
import { RevealDirective } from '../../../../core/directives/reveal.directive';
import { ServiceCard } from '../../../../components/service-card/service-card';
import { SERVICES } from '../../../../data/services.data';
import { NxIcon } from '../../../../shared/components/nx-icon/nx-icon';
import { NxSectionHeading } from '../../../../shared/components/section-heading/section-heading';
import { HOME } from '../../../../data/page-content.data';

@Component({
  selector: 'nx-services-overview',
  imports: [RouterLink, LinkDirective, RevealDirective, ServiceCard, NxIcon, NxSectionHeading],
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `
    <section class="relative overflow-hidden bg-ink-850 py-9 sm:py-12">

      <div class="nx-container relative">
        <div class="flex flex-col gap-6 sm:flex-row sm:items-end sm:justify-between" nxReveal>
          <nx-section-heading
            [title]="t.title"
            [description]="t.description"
          />
          <a nxLink routerLink="/services" class="shrink-0 text-sm">
            {{ t.linkLabel }}
            <nx-icon name="arrowRight" [size]="15" />
          </a>
        </div>

        <div class="nx-equal mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
          @for (service of services; track service.slug; let index = $index) {
            <div nxReveal nxRevealDelay="{{ index * 70 }}">
              <nx-service-card [service]="service" [index]="index" />
            </div>
          }
        </div>
      </div>
    </section>
  `,
})
export class ServicesOverviewSection {
  protected readonly t = HOME.services;
  protected readonly services = SERVICES;
}
