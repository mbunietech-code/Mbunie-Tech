import { ChangeDetectionStrategy, Component, computed, input } from '@angular/core';
import { RouterLink } from '@angular/router';
import type { Project } from '../../models/project.model';
import { NxIcon } from '../../shared/components/nx-icon/nx-icon';
import { NxTechVisual } from '../../shared/components/tech-visual/tech-visual';

/** Portfolio card: generated cover artwork, metadata and a link to the case study. */
@Component({
  selector: 'nx-project-card',
  imports: [RouterLink, NxIcon, NxTechVisual],
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `
    <article class="group h-full">
      <a [routerLink]="['/projects', project().slug]" class="nx-card block h-full overflow-hidden">
        <div class="relative overflow-hidden">
          <div
            class="transition-transform duration-700 ease-[cubic-bezier(0.16,1,0.3,1)] group-hover:scale-[1.05]"
          >
            @if (project().image) {
              <img [src]="project().image" [alt]="project().title" class="block aspect-[480/340] w-full object-cover" />
            } @else {
              <nx-tech-visual [variant]="project().visual" [accent]="project().accent" tone="dark" />
            }
          </div>
        </div>

        <div class="p-6">
          <p class="text-[0.72rem] font-medium uppercase tracking-[0.14em] text-mist-600">
            {{ project().category }} · {{ project().client }} · {{ project().year }}
          </p>

          <h3 class="nx-h4 mt-3 text-ink-950 transition-colors duration-300 group-hover:text-brand-600">
            {{ project().title }}
          </h3>

          <p class="mt-2.5 text-sm leading-relaxed text-mist-600">{{ project().summary }}</p>

          <p class="mt-4 text-xs leading-relaxed text-mist-600">{{ technologies() }}</p>

          <span class="mt-5 inline-flex items-center gap-2 text-sm font-semibold text-brand-600">
            View project
            <nx-icon name="arrowUpRight" [size]="15" />
          </span>
        </div>
      </a>
    </article>
  `,
})
export class ProjectCard {
  readonly project = input.required<Project>();

  protected readonly technologies = computed(() =>
    this.project().technologies.slice(0, 3).join(' · '),
  );
}
