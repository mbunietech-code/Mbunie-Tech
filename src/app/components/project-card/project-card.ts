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
      <a [routerLink]="['/projects', project().slug]" class="nx-card flex h-full flex-col overflow-hidden">
        <!-- Cover: a short, centred crop so cards stay compact -->
        <div class="relative aspect-[16/8] shrink-0 overflow-hidden bg-ink-850">
          @if (project().image) {
            <img
              [src]="project().image"
              [alt]="project().title"
              class="absolute inset-0 h-full w-full object-cover transition-transform duration-700 group-hover:scale-[1.04]"
            />
          } @else {
            <nx-tech-visual
              [variant]="project().visual"
              [accent]="project().accent"
              tone="dark"
              class="absolute inset-x-0 top-1/2 -translate-y-1/2 transition-transform duration-700 group-hover:scale-[1.04]"
            />
          }
          <span
            class="absolute left-3 top-3 rounded bg-brand-400 px-2.5 py-1 text-[0.68rem] font-extrabold uppercase tracking-[0.12em] text-ink-950"
          >
            {{ project().category }}
          </span>
        </div>

        <div class="flex flex-1 flex-col p-5">
          <h3 class="nx-h4 text-ink-950 transition-colors duration-300 group-hover:text-brand-700">
            {{ project().title }}
          </h3>
          <p class="mt-1 text-xs font-semibold text-mist-600">{{ project().client }} · {{ project().year }}</p>

          <p class="mb-4 mt-3 line-clamp-2 text-sm leading-relaxed text-mist-600">{{ project().summary }}</p>

          <!-- Footer: the headline result on the left, the action on the right -->
          <div class="mt-auto flex items-end justify-between gap-4 border-t border-mist-200 pt-4">
            @if (result(); as r) {
              <div class="min-w-0">
                <p class="font-display text-xl font-extrabold leading-none text-ink-950">{{ r.value }}</p>
                <p class="mt-1 truncate text-xs text-mist-600">{{ r.label }}</p>
              </div>
            } @else {
              <p class="min-w-0 truncate text-xs text-mist-600">{{ technologies() }}</p>
            }
            <span class="inline-flex shrink-0 items-center gap-1.5 text-sm font-bold text-brand-700">
              View
              <nx-icon name="arrowUpRight" [size]="15" />
            </span>
          </div>
        </div>
      </a>
    </article>
  `,
})
export class ProjectCard {
  readonly project = input.required<Project>();

  /** The first outcome is the project's headline result. */
  protected readonly result = computed(() => this.project().outcomes[0] ?? null);

  protected readonly technologies = computed(() =>
    this.project().technologies.slice(0, 3).join(' · '),
  );
}
