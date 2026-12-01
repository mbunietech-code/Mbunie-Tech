import { ChangeDetectionStrategy, Component, inject } from '@angular/core';
import { RouterLink } from '@angular/router';
import { ButtonDirective } from '../../core/directives/button.directive';
import { ContentService } from '../../core/services/content.service';
import { PRODUCTS_PAGE } from '../../data/page-content.data';
import type { Product } from '../../models/product.model';
import { NxCtaBand } from '../../shared/components/cta-band/cta-band';
import { NxPageHero } from '../../shared/components/page-hero/page-hero';

@Component({
  selector: 'nx-products-page',
  imports: [RouterLink, ButtonDirective, NxPageHero, NxCtaBand],
  changeDetection: ChangeDetectionStrategy.OnPush,
  templateUrl: './products.html',
})
export class ProductsPage {
  private readonly content = inject(ContentService);

  protected readonly t = PRODUCTS_PAGE;
  protected readonly products = this.content.products();

  protected askLink(product: Product): string | null {
    return this.content.whatsappLink(`Hello, I would like to ask about ${product.name}.`);
  }
}
