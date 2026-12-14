import { ChangeDetectionStrategy, Component, computed, effect, inject, input } from '@angular/core';
import { Title } from '@angular/platform-browser';
import { RouterLink } from '@angular/router';
import { ButtonDirective, LinkDirective } from '../../../core/directives/button.directive';
import { RevealDirective } from '../../../core/directives/reveal.directive';
import { ProcessStep } from '../../../components/process-step/process-step';
import { ProjectCard } from '../../../components/project-card/project-card';
import { PROJECTS } from '../../../data/projects.data';
import { SERVICES } from '../../../data/services.data';
import { BRAND, PROCESS_STEPS } from '../../../data/site.data';
import { NxCtaBand } from '../../../shared/components/cta-band/cta-band';
import { NxIcon } from '../../../shared/components/nx-icon/nx-icon';
import { NxTechVisual } from '../../../shared/components/tech-visual/tech-visual';

@Component({
  selector: 'nx-service-detail-page',
  imports: [
    RouterLink,
    ButtonDirective,
    LinkDirective,
    RevealDirective,
    ProcessStep,
    ProjectCard,
    NxCtaBand,
    NxIcon,
    NxTechVisual,
  ],
  changeDetection: ChangeDetectionStrategy.OnPush,
  templateUrl: './service-detail.html',
})
export class ServiceDetailPage {
  /** Bound from the `:slug` route parameter. */
  readonly slug = input<string>('');

  private readonly title = inject(Title);

  protected readonly processSteps = PROCESS_STEPS;
  protected readonly service = computed(() => SERVICES.find((service) => service.slug === this.slug()) ?? null);

  protected readonly related = computed(() => {
    const service = this.service();
    if (!service) return [];
    return PROJECTS.filter((project) =>
      project.services.some((name) => name.toLowerCase() === service.title.toLowerCase()),
    ).slice(0, 3);
  });

  protected readonly otherServices = computed(() =>
    SERVICES.filter((service) => service.slug !== this.slug()).slice(0, 5),
  );

  constructor() {
    effect(() => {
      const service = this.service();
      this.title.setTitle(service ? `${service.title} | Services | ${BRAND.name}` : `Service not found | ${BRAND.name}`);
    });
  }
}
