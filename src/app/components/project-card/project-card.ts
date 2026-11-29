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
            <nx-tech-visual [variant]="project().visual" [accent]="project().accent" tone="dark" />
          </div>
          <span
            class="nx-chip absolute left-4 top-4 border border-white/15 bg-ink-950/70 text-white backdrop-blur"
          >
            {{ project().category }}
          </span>
        </div>

        <div class="p-6">
          <div class="flex items-center justify-between text-[0.72rem] font-medium uppercase tracking-[0.14em] text-mist-500">
            <span>{{ project().client }}</span>
            <span>{{ project().year }}</span>
          </div>

          <h3 class="nx-h4 mt-3 text-ink-950 transition-colors duration-300 group-hover:text-brand-600">
            {{ project().title }}
          </h3>

          <p class="mt-2.5 text-sm leading-relaxed text-mist-600">{{ project().summary }}</p>

          <ul class="mt-4 flex flex-wrap gap-1.5" aria-label="Technologies used">
            @for (tech of technologies(); track tech) {
              <li class="nx-chip bg-mist-100 text-mist-600">{{ tech }}</li>
            }
          </ul>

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

  protected readonly technologies = computed(() => this.project().technologies.slice(0, 3));
}
