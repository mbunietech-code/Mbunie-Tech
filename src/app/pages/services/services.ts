import { ChangeDetectionStrategy, Component } from '@angular/core';
import { RouterLink } from '@angular/router';
import { ButtonDirective, LinkDirective } from '../../core/directives/button.directive';
import { RevealDirective } from '../../core/directives/reveal.directive';
import { SERVICES } from '../../data/services.data';
import type { Service } from '../../models/service.model';
import { NxCtaBand } from '../../shared/components/cta-band/cta-band';
import { NxIcon } from '../../shared/components/nx-icon/nx-icon';
import { NxPageHero } from '../../shared/components/page-hero/page-hero';
import { NxTechVisual } from '../../shared/components/tech-visual/tech-visual';
import { SERVICES_PAGE } from '../../data/page-content.data';

@Component({
  selector: 'nx-services-page',
  imports: [
    RouterLink,
    ButtonDirective,
    LinkDirective,
    RevealDirective,
    NxIcon,
    NxPageHero,
    NxTechVisual,
    NxCtaBand,
  ],
  changeDetection: ChangeDetectionStrategy.OnPush,
  templateUrl: './services.html',
})
export class ServicesPage {
  protected readonly t = SERVICES_PAGE;
  protected readonly services = SERVICES;

  protected isEven(index: number): boolean {
    return index % 2 === 0;
  }

  protected anchor(service: Service): string {
    return `#${service.slug}`;
  }

  protected techList(service: Service): string {
    return service.technologies.join(' · ');
  }
}
