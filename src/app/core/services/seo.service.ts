import { DOCUMENT } from '@angular/common';
import { Injectable, inject } from '@angular/core';
import { Meta, Title } from '@angular/platform-browser';
import { ActivatedRouteSnapshot, NavigationEnd, Router } from '@angular/router';
import { filter } from 'rxjs';

export const SITE_ORIGIN = 'https://mt.co.tz';

/** Keeps description, canonical address and share tags in step with the current page. */
@Injectable({ providedIn: 'root' })
export class SeoService {
  private readonly router = inject(Router);
  private readonly meta = inject(Meta);
  private readonly title = inject(Title);
  private readonly document = inject(DOCUMENT);

  start(): void {
    const fallback = this.meta.getTag('name="description"')?.content ?? '';
    this.router.events.pipe(filter((e): e is NavigationEnd => e instanceof NavigationEnd)).subscribe((event) => {
      let route: ActivatedRouteSnapshot = this.router.routerState.snapshot.root;
      while (route.firstChild) route = route.firstChild;
      const path = event.urlAfterRedirects.split(/[?#]/)[0];
      const url = SITE_ORIGIN + path;
      const description: string = route.data['description'] ?? fallback;
      const hidden = !!route.data['noindex'] || /^\/(admin|portal|auth|login|register)\b/.test(path);

      this.meta.updateTag({ name: 'description', content: description });
      this.meta.updateTag({ name: 'robots', content: hidden ? 'noindex, nofollow' : 'index, follow' });
      this.meta.updateTag({ property: 'og:url', content: url });
      this.meta.updateTag({ property: 'og:description', content: description });
      // The page title is applied after this event.
      queueMicrotask(() => this.meta.updateTag({ property: 'og:title', content: this.title.getTitle() }));

      let link = this.document.querySelector<HTMLLinkElement>('link[rel="canonical"]');
      if (!link) {
        link = this.document.createElement('link');
        link.rel = 'canonical';
        this.document.head.appendChild(link);
      }
      link.href = url;
    });
  }
}
