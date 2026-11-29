import type { Testimonial } from '../models/testimonial.model';

export const TESTIMONIALS: Testimonial[] = [
  {
    quote:
      'APKnation rebuilt our reporting platform in four months. What used to take the data team a full day now updates while you watch — and the interface finally makes sense to non-technical users.',
    author: 'Elena Marchetti',
    role: 'VP Product',
    company: 'Aureon',
    initials: 'EM',
    rating: 5,
  },
  {
    quote:
      'They pushed back on half our initial scope, and they were right to. The team that shipped our mobile app is the same team that supports it, which is rarer than it should be.',
    author: 'Daniel Osei',
    role: 'CTO',
    company: 'Vectra Health',
    initials: 'DO',
    rating: 5,
  },
  {
    quote:
      'The migration ran for eleven weeks without a single minute of downtime. Our platform engineers learned more in that engagement than in the previous two years of consulting.',
    author: 'Priya Raman',
    role: 'Director of Engineering',
    company: 'Orbital Logistics',
    initials: 'PR',
    rating: 5,
  },
  {
    quote:
      'Their AI team refused to ship anything without an evaluation set. It slowed the first sprint and saved us the next six months of arguing about whether it actually worked.',
    author: 'Marcus Lindqvist',
    role: 'Head of Risk',
    company: 'Fintrail',
    initials: 'ML',
    rating: 5,
  },
];
