import { BootstrapContext, bootstrapApplication } from '@angular/platform-browser';
import { mergeApplicationConfig } from '@angular/core';
import { provideServerRendering, withRoutes } from '@angular/ssr';
import { App } from './app/app';
import { appConfig } from './app/app.config';
import { serverRoutes } from './app/app.routes.server';
import { addGrowthLinks } from './app/core/content/load-site-content';
import { CLIENT_LOGOS } from './app/data/site.data';
import { TESTIMONIALS } from './app/data/testimonials.data';

// Prerendering uses the built-in defaults. Sample quotes and client names must never
// be baked into static HTML; real ones arrive from the admin when the page loads.
TESTIMONIALS.splice(0);
CLIENT_LOGOS.splice(0);
addGrowthLinks();

const config = mergeApplicationConfig(appConfig, { providers: [provideServerRendering(withRoutes(serverRoutes))] });

export default (context: BootstrapContext) => bootstrapApplication(App, config, context);
