import { Injectable } from '@angular/core';
import { WHATSAPP } from '../../data/page-content.data';
import { PRODUCTS } from '../../data/products.data';
import type { Product } from '../../models/product.model';

/** Read access to admin-managed products and chat settings. */
@Injectable({ providedIn: 'root' })
export class ContentService {
  products(): Product[] {
    return PRODUCTS.filter((product) => product.published);
  }

  /** WhatsApp chat link, or `null` while no valid number is configured. */
  whatsappLink(message?: string): string | null {
    const digits = WHATSAPP.number.replace(/\D/g, '');
    if (digits.length < 10 || digits.length > 15) return null;
    return `https://wa.me/${digits}?text=${encodeURIComponent(message ?? WHATSAPP.message)}`;
  }
}
