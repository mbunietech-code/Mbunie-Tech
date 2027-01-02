import { ChangeDetectionStrategy, Component } from '@angular/core';
import { RouterLink } from '@angular/router';
import { iconByName } from '../../core/icons';
import { INDUSTRIES, INDUSTRIES_PAGE } from '../../data/growth.data';
import { NxCtaBand } from '../../shared/components/cta-band/cta-band';
import { NxIcon } from '../../shared/components/nx-icon/nx-icon';
import { NxPageHero } from '../../shared/components/page-hero/page-hero';

@Component({
  selector: 'nx-industries-page',
  imports: [RouterLink, NxPageHero, NxIcon, NxCtaBand],
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `
    <nx-page-hero [title]="page.title" [description]="page.description" />
    <section class="nx-section">
      <ul class="nx-container grid gap-5 md:grid-cols-2">
        @for (item of items; track item.slug) {
          <li>
            <a class="nx-card block h-full rounded-md p-6" [routerLink]="['/industries', item.slug]">
              <nx-icon [name]="icon(item.icon)" [size]="28" class="text-brand-600" />
              <h2 class="nx-h3 mt-4">{{ item.title }}</h2>
              <p class="mt-2 text-mist-600">{{ item.summary }}</p>
            </a>
          </li>
        }
      </ul>
    </section>
    <nx-cta-band title="Your sector is not listed?" description="Tell us how your work runs today." />
  `,
})
export class IndustriesPage {
  protected readonly page = INDUSTRIES_PAGE;
  protected readonly items = INDUSTRIES;
  protected readonly icon = iconByName;
}
