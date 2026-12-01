import { bootstrapApplication } from '@angular/platform-browser';
import { loadSiteContent } from './app/core/content/load-site-content';

// Content is applied first; the app is imported afterwards so that routes and
// components see what the admin has published.
loadSiteContent()
  .then(async () => {
    const [{ App }, { appConfig }] = await Promise.all([import('./app/app'), import('./app/app.config')]);
    await bootstrapApplication(App, appConfig);
  })
  .catch((err) => console.error(err));
