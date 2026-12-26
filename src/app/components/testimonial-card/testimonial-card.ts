import { ChangeDetectionStrategy, Component, computed, input } from '@angular/core';
import { NxIcon } from '../../shared/components/nx-icon/nx-icon';
import type { Testimonial } from '../../models/testimonial.model';

/** Client quote with generated initials avatar. */
@Component({
  selector: 'nx-testimonial-card',
  imports: [NxIcon],
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `
    <figure class="nx-card flex h-full flex-col p-7">
      <span class="text-brand-400" aria-hidden="true">
        <nx-icon name="quote" [size]="26" />
      </span>

      <blockquote [title]="testimonial().quote" class="nx-clamp mt-5 mb-auto [--lines:8] text-[0.97rem] leading-relaxed text-mist-700">
        “{{ testimonial().quote }}”
      </blockquote>

      <figcaption class="mt-6 flex items-center gap-4 border-t border-mist-200 pt-5">
        @if (testimonial().photo) {
          <img [src]="testimonial().photo" alt="" class="h-11 w-11 shrink-0 rounded-full object-cover" />
        } @else {
        <span
          class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-brand-600 text-sm font-semibold text-white"
          aria-hidden="true"
        >
          {{ testimonial().initials }}
        </span>
        }
        <span class="min-w-0">
          <span class="block truncate text-sm font-semibold text-ink-950">{{ testimonial().author }}</span>
          <span class="block truncate text-xs text-mist-600">
            {{ testimonial().role }}, {{ testimonial().company }}
          </span>
        </span>
        <span class="ml-auto flex gap-0.5 text-brand-500" [attr.aria-label]="testimonial().rating + ' out of 5 stars'">
          @for (star of stars(); track star) {
            <nx-icon name="star" [size]="14" [filled]="true" />
          }
        </span>
      </figcaption>
    </figure>
  `,
})
export class TestimonialCard {
  readonly testimonial = input.required<Testimonial>();
  protected readonly stars = computed(() =>
    Array.from({ length: Math.min(5, Math.max(0, this.testimonial().rating)) }, (_, i) => i),
  );
}
