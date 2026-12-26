import { ChangeDetectionStrategy, Component, input } from '@angular/core';
import type { TeamMember } from '../../models/team.model';

/** Team member card with a generated monogram avatar. */
@Component({
  selector: 'nx-team-card',
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `
    <article class="nx-card-dark group h-full rounded-2xl p-6 transition-transform duration-500 hover:-translate-y-1.5">
      <div class="flex items-center gap-4">
        @if (member().photo) {
          <img [src]="member().photo" alt="" class="h-14 w-14 shrink-0 rounded-xl object-cover" />
        } @else {
        <span
          class="flex h-14 w-14 shrink-0 items-center justify-center rounded-xl bg-brand-600 font-display text-lg font-semibold text-white"
          aria-hidden="true"
        >
          {{ member().initials }}
        </span>
        }
        <div class="min-w-0">
          <h3 class="truncate text-base font-semibold text-white">{{ member().name }}</h3>
          <p class="truncate text-sm text-brand-400">{{ member().role }}</p>
        </div>
      </div>

      <p class="nx-clamp mt-4 text-sm leading-relaxed text-mist-400" [title]="member().bio">{{ member().bio }}</p>

      <p class="nx-clamp mt-4 text-xs leading-relaxed [--lines:2] text-mist-400">
        {{ member().expertise.join(' · ') }}
      </p>
    </article>
  `,
})
export class TeamCard {
  readonly member = input.required<TeamMember>();
}
