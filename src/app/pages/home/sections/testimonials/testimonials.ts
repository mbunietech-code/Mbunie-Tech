import { ChangeDetectionStrategy, Component } from '@angular/core';
import { RevealDirective } from '../../../../core/directives/reveal.directive';
import { TestimonialCard } from '../../../../components/testimonial-card/testimonial-card';
import { TESTIMONIALS } from '../../../../data/testimonials.data';
import { NxSectionHeading } from '../../../../shared/components/section-heading/section-heading';
import { HOME } from '../../../../data/page-content.data';

@Component({
  selector: 'nx-home-testimonials',
  imports: [RevealDirective, TestimonialCard, NxSectionHeading],
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `
    <section class="bg-white py-9 sm:py-12">
      <div class="nx-container">
        <div nxReveal>
          <nx-section-heading
            align="center"
            [title]="t.title"
            [description]="t.description"
            tone="light"
          />
        </div>

        <div class="nx-equal mt-8 grid gap-6 md:grid-cols-2 lg:grid-cols-4">
          @for (testimonial of testimonials; track testimonial.author; let index = $index) {
            <div nxReveal nxRevealDelay="{{ index * 90 }}">
              <nx-testimonial-card [testimonial]="testimonial" />
            </div>
          }
        </div>
      </div>
    </section>
  `,
})
export class TestimonialsSection {
  protected readonly t = HOME.testimonials;
  protected readonly testimonials = TESTIMONIALS;
}
