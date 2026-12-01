import { ChangeDetectionStrategy, Component, computed, effect, inject, input } from '@angular/core';
import { RouterLink } from '@angular/router';
import { Title } from '@angular/platform-browser';
import { ButtonDirective, LinkDirective } from '../../../core/directives/button.directive';
import { RevealDirective } from '../../../core/directives/reveal.directive';
import { ProjectCard } from '../../../components/project-card/project-card';
import { PROJECTS, findProjectBySlug } from '../../../data/projects.data';
import { NxCtaBand } from '../../../shared/components/cta-band/cta-band';
import { NxIcon } from '../../../shared/components/nx-icon/nx-icon';
import { NxTechVisual } from '../../../shared/components/tech-visual/tech-visual';
import { PROJECT_DETAIL } from '../../../data/page-content.data';
import { BRAND } from '../../../data/site.data';

@Component({
  selector: 'nx-project-detail-page',
  imports: [
    RouterLink,
    ButtonDirective,
    LinkDirective,
    RevealDirective,
    ProjectCard,
    NxIcon,
    NxTechVisual,
    NxCtaBand,
  ],
  changeDetection: ChangeDetectionStrategy.OnPush,
  templateUrl: './project-detail.html',
})
export class ProjectDetailPage {
  protected readonly t = PROJECT_DETAIL;
  /** Bound from the `:slug` route parameter. */
  readonly slug = input<string>('');

  private readonly title = inject(Title);

  protected readonly project = computed(() => findProjectBySlug(this.slug()));

  protected readonly related = computed(() => {
    const current = this.project();
    const others = PROJECTS.filter((project) => project.slug !== current?.slug);
    const sameCategory = others.filter((project) => project.category === current?.category);
    return [...sameCategory, ...others.filter((project) => project.category !== current?.category)].slice(0, 3);
  });

  constructor() {
    effect(() => {
      const project = this.project();
      this.title.setTitle(project ? `${project.title} | ${BRAND.name} case study` : `Project not found | ${BRAND.name}`);
    });
  }
}
