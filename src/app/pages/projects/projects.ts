import { ChangeDetectionStrategy, Component, computed, signal } from '@angular/core';
import { RevealDirective } from '../../core/directives/reveal.directive';
import { ProjectCard } from '../../components/project-card/project-card';
import { PROJECT_CATEGORIES, PROJECTS } from '../../data/projects.data';
import type { ProjectCategory } from '../../models/project.model';
import { NxPageHero } from '../../shared/components/page-hero/page-hero';
import { NxEmptyState } from '../../shared/components/empty-state/empty-state';
import { NxCtaBand } from '../../shared/components/cta-band/cta-band';
import { PROJECTS_PAGE } from '../../data/page-content.data';

type Filter = ProjectCategory | 'All';

@Component({
  selector: 'nx-projects-page',
  imports: [RevealDirective, ProjectCard, NxPageHero, NxEmptyState, NxCtaBand],
  changeDetection: ChangeDetectionStrategy.OnPush,
  templateUrl: './projects.html',
})
export class ProjectsPage {
  protected readonly t = PROJECTS_PAGE;
  protected readonly categories = PROJECT_CATEGORIES;
  protected readonly active = signal<Filter>('All');

  protected readonly filtered = computed(() => {
    const category = this.active();
    return category === 'All' ? PROJECTS : PROJECTS.filter((project) => project.category === category);
  });

  protected select(category: Filter): void {
    this.active.set(category);
  }

  protected count(category: Filter): number {
    return category === 'All'
      ? PROJECTS.length
      : PROJECTS.filter((project) => project.category === category).length;
  }
}
