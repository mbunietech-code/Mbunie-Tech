import type { VisualVariant } from './site.model';

export type ProjectCategory = 'Web' | 'Mobile' | 'Cloud' | 'Design';

export interface ProjectOutcome {
  value: string;
  label: string;
}

export interface Project {
  slug: string;
  title: string;
  client: string;
  category: ProjectCategory;
  year: number;
  /** One line shown on cards. */
  summary: string;
  /** Case study copy for the detail view. */
  challenge: string;
  solution: string;
  outcomes: ProjectOutcome[];
  technologies: string[];
  services: string[];
  featured: boolean;
  visual: VisualVariant;
  /** Accent used by the generated cover artwork. */
  accent: 'brand' | 'iris';
  /** Uploaded cover; generated artwork is used when empty. */
  image?: string;
}
