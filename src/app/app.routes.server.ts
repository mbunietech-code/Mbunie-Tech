import { RenderMode, ServerRoute } from '@angular/ssr';
import { INDUSTRIES } from './data/growth.data';
import { SERVICES } from './data/services.data';

/** Public pages become static HTML at build time; everything else renders in the browser. */
const pages = ['', 'about', 'services', 'products', 'industries', 'estimate', 'contact', 'privacy', 'terms', 'accessibility'];

export const serverRoutes: ServerRoute[] = [
  ...pages.map((path): ServerRoute => ({ path, renderMode: RenderMode.Prerender })),
  { path: 'services/:slug', renderMode: RenderMode.Prerender, getPrerenderParams: async () => SERVICES.map(({ slug }) => ({ slug })) },
  { path: 'industries/:slug', renderMode: RenderMode.Prerender, getPrerenderParams: async () => INDUSTRIES.map(({ slug }) => ({ slug })) },
  { path: '**', renderMode: RenderMode.Client },
];
