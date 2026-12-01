export interface Testimonial {
  quote: string;
  author: string;
  role: string;
  company: string;
  /** Initials used for the generated avatar. */
  initials: string;
  rating: number;
  photo?: string;
}
