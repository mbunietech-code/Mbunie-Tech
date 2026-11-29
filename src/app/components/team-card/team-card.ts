import { ChangeDetectionStrategy, Component, input } from '@angular/core';
import type { TeamMember } from '../../models/team.model';

/** Team member card with a generated monogram avatar. */
@Component({
  selector: 'nx-team-card',
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `
    <article class="nx-card-dark group h-full rounded-2xl p-6 transition-transform duration-500 hover:-translate-y-1.5">
      <div class="flex items-center gap-4">
        <span
          class="flex h-14 w-14 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-brand-500 via-brand-400 to-iris-500 font-display text-lg font-semibold text-white shadow-[0_14px_30px_-16px_rgba(47,107,255,0.9)]"
          aria-hidden="true"
        >
          {{ member().initials }}
        </span>
        <div class="min-w-0">
          <h3 class="truncate text-base font-semibold text-white">{{ member().name }}</h3>
          <p class="truncate text-sm text-brand-400">{{ member().role }}</p>
        </div>
      </div>

      <p class="mt-4 text-sm leading-relaxed text-mist-400">{{ member().bio }}</p>

      <ul class="mt-4 flex flex-wrap gap-1.5" aria-label="Expertise">
        @for (skill of member().expertise; track skill) {
          <li class="nx-chip border border-white/10 bg-white/5 text-mist-300">{{ skill }}</li>
        }
      </ul>
    </article>
  `,
})
export class TeamCard {
  readonly member = input.required<TeamMember>();
}
