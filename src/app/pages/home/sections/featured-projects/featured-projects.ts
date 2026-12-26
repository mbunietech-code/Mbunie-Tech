import { ChangeDetectionStrategy, Component } from '@angular/core';
import { RouterLink } from '@angular/router';
import { LinkDirective } from '../../../../core/directives/button.directive';
import { RevealDirective } from '../../../../core/directives/reveal.directive';
import { PRODUCTS } from '../../../../data/products.data';
import { NxIcon } from '../../../../shared/components/nx-icon/nx-icon';
import { NxSectionHeading } from '../../../../shared/components/section-heading/section-heading';
import { HOME, PRODUCTS_PAGE } from '../../../../data/page-content.data';

@Component({
  selector: 'nx-featured-projects',
  imports: [RouterLink, LinkDirective, RevealDirective, NxIcon, NxSectionHeading],
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `
    <section class="relative overflow-hidden bg-ink-900 nx-photo-bg nx-photo-bg--still py-9 sm:py-12">

      <div class="nx-container relative">
        <div class="flex flex-col gap-6 sm:flex-row sm:items-end sm:justify-between" nxReveal>
          <nx-section-heading
            [title]="t.title"
            [description]="t.description"
          />
          <a nxLink routerLink="/products" class="shrink-0 text-sm">
            {{ t.linkLabel }}
            <nx-icon name="arrowRight" [size]="15" />
          </a>
        </div>

        <div class="nx-equal mt-8 grid gap-6 md:grid-cols-2 lg:grid-cols-3">
          @for (product of products; track product.slug; let index = $index) {
            <div nxReveal nxRevealDelay="{{ index * 110 }}">
              <article class="nx-card flex h-full flex-col overflow-hidden p-6">
                @if (product.image) {
                  <img [src]="product.image" [alt]="product.name" loading="lazy" class="mb-5 aspect-video w-full rounded-xl object-cover" />
                }
                <h3 class="nx-h3 nx-clamp-title text-ink-950" [title]="product.name">{{ product.name }}</h3>
                <p class="nx-clamp mt-3 text-sm leading-relaxed text-mist-600">{{ product.summary || comingSoon }}</p>
                <a nxLink routerLink="/products" class="mt-auto pt-5 text-sm">View product</a>
              </article>
            </div>
          }
        </div>
      </div>
    </section>
  `,
})
export class FeaturedProjectsSection {
  protected readonly t = HOME.featured;
  protected readonly comingSoon = PRODUCTS_PAGE.comingSoon;
  protected readonly products = PRODUCTS.filter((product) => product.published).slice(0, 3);
}
