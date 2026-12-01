export interface Product {
  slug: string;
  name: string;
  summary: string;
  features: string[];
  /** Live product address, empty when there is none yet. */
  url: string;
  image: string;
  published: boolean;
}
