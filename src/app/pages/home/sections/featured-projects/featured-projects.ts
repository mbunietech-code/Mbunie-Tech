import { ChangeDetectionStrategy, Component } from '@angular/core';
import { RouterLink } from '@angular/router';
import { LinkDirective } from '../../../../core/directives/button.directive';
import { RevealDirective } from '../../../../core/directives/reveal.directive';
import { ProjectCard } from '../../../../components/project-card/project-card';
import { FEATURED_PROJECTS } from '../../../../data/projects.data';
import { NxIcon } from '../../../../shared/components/nx-icon/nx-icon';
import { NxSectionHeading } from '../../../../shared/components/section-heading/section-heading';
import { HOME } from '../../../../data/page-content.data';

@Component({
  selector: 'nx-featured-projects',
  imports: [RouterLink, LinkDirective, RevealDirective, ProjectCard, NxIcon, NxSectionHeading],
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `
    <section class="relative overflow-hidden bg-ink-900 nx-photo-bg py-9 sm:py-12">

      <div class="nx-container relative">
        <div class="flex flex-col gap-6 sm:flex-row sm:items-end sm:justify-between" nxReveal>
          <nx-section-heading
            [title]="t.title"
            [description]="t.description"
          />
          <a nxLink routerLink="/projects" class="shrink-0 text-sm">
            {{ t.linkLabel }}
            <nx-icon name="arrowRight" [size]="15" />
          </a>
        </div>

        <div class="mt-8 grid gap-6 md:grid-cols-2 lg:grid-cols-3">
          @for (project of projects; track project.slug; let index = $index) {
            <div nxReveal nxRevealDelay="{{ index * 110 }}">
              <nx-project-card [project]="project" />
            </div>
          }
        </div>
      </div>
    </section>
  `,
})
export class FeaturedProjectsSection {
  protected readonly t = HOME.featured;
  protected readonly projects = FEATURED_PROJECTS.slice(0, 3);
}
