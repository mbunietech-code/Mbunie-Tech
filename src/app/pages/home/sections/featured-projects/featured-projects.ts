import { ChangeDetectionStrategy, Component } from '@angular/core';
import { RouterLink } from '@angular/router';
import { LinkDirective } from '../../../../core/directives/button.directive';
import { RevealDirective } from '../../../../core/directives/reveal.directive';
import { ProjectCard } from '../../../../components/project-card/project-card';
import { FEATURED_PROJECTS } from '../../../../data/projects.data';
import { NxIcon } from '../../../../shared/components/nx-icon/nx-icon';
import { NxSectionHeading } from '../../../../shared/components/section-heading/section-heading';

@Component({
  selector: 'nx-featured-projects',
  imports: [RouterLink, LinkDirective, RevealDirective, ProjectCard, NxIcon, NxSectionHeading],
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `
    <section class="relative overflow-hidden bg-ink-950 py-20 sm:py-28">
      <div class="absolute inset-0 nx-grid-bg opacity-40" aria-hidden="true"></div>
      <div class="nx-glow nx-glow--brand left-[-14%] top-1/3 h-[26rem] w-[26rem]" aria-hidden="true"></div>

      <div class="nx-container relative">
        <div class="flex flex-col gap-6 sm:flex-row sm:items-end sm:justify-between" nxReveal>
          <nx-section-heading
            eyebrow="Selected work"
            title="Products we have shipped"
            description="A snapshot of recent engagements — measured outcomes, not mood boards."
          />
          <a nxLink routerLink="/projects" class="shrink-0 text-sm">
            All projects
            <nx-icon name="arrowRight" [size]="15" />
          </a>
        </div>

        <div class="mt-12 grid gap-6 md:grid-cols-2 lg:grid-cols-3">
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
  protected readonly projects = FEATURED_PROJECTS.slice(0, 3);
}
