import { ChangeDetectionStrategy, Component } from '@angular/core';
import { RouterLink } from '@angular/router';
import { LinkDirective } from '../../../../core/directives/button.directive';
import { RevealDirective } from '../../../../core/directives/reveal.directive';
import { ServiceCard } from '../../../../components/service-card/service-card';
import { SERVICES } from '../../../../data/services.data';
import { NxIcon } from '../../../../shared/components/nx-icon/nx-icon';
import { NxSectionHeading } from '../../../../shared/components/section-heading/section-heading';

@Component({
  selector: 'nx-services-overview',
  imports: [RouterLink, LinkDirective, RevealDirective, ServiceCard, NxIcon, NxSectionHeading],
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `
    <section class="relative overflow-hidden bg-ink-950 py-20 sm:py-28">
      <div class="absolute inset-0 nx-grid-bg opacity-40" aria-hidden="true"></div>
      <div class="nx-glow nx-glow--iris right-[-12%] top-1/4 h-[26rem] w-[26rem]" aria-hidden="true"></div>

      <div class="nx-container relative">
        <div class="flex flex-col gap-6 sm:flex-row sm:items-end sm:justify-between" nxReveal>
          <nx-section-heading
            eyebrow="What we do"
            title="Capabilities that cover the whole build"
            description="Six practices, one accountable team. Pick a single service or let us run the entire product."
          />
          <a nxLink routerLink="/services" class="shrink-0 text-sm">
            All services
            <nx-icon name="arrowRight" [size]="15" />
          </a>
        </div>

        <div class="mt-12 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
          @for (service of services; track service.slug; let index = $index) {
            <div nxReveal nxRevealDelay="{{ index * 70 }}">
              <nx-service-card [service]="service" />
            </div>
          }
        </div>
      </div>
    </section>
  `,
})
export class ServicesOverviewSection {
  protected readonly services = SERVICES;
}
