import type { LucideIcon } from '@lucide/angular';
import type { VisualVariant } from './site.model';

export interface Service {
  slug: string;
  title: string;
  /** Short copy used in grids and overview sections. */
  summary: string;
  /** Long copy used on the services detail page. */
  description: string;
  icon: LucideIcon;
  visual: VisualVariant;
  /** Concrete outcomes a client gets from this service. */
  benefits: string[];
  technologies: string[];
  deliverables: string[];
}
