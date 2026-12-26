import { DOCUMENT } from '@angular/common';
import { DestroyRef, Injectable, inject } from '@angular/core';
import { NavigationEnd, Router } from '@angular/router';
import { filter } from 'rxjs';

/** Pages that belong to signed-in people are never measured. */
const PRIVATE = /^\/(admin|portal|login|register|auth)(\/|$)/;
const IDLE_MS = 60_000;

/**
 * Anonymous analytics: which pages and sections are on screen, and for how long.
 * No cookies and no personal data; respects Do Not Track and Global Privacy Control.
 */
@Injectable({ providedIn: 'root' })
export class VisitTracker {
  private readonly router = inject(Router);
  private readonly document = inject(DOCUMENT);
  private readonly destroyRef = inject(DestroyRef);
  private started = false;
  private path = '';
  private seconds = 0;
  private counted = false;
  private readonly sections = new Map<string, number>();
  private lastInput = Date.now();

  start(): void {
    const view = this.document.defaultView;
    const nav = view?.navigator as (Navigator & { globalPrivacyControl?: boolean }) | undefined;
    if (this.started || !view || !nav || nav.doNotTrack === '1' || nav.globalPrivacyControl) return;
    this.started = true;

    const active = (): void => { this.lastInput = Date.now(); };
    const inputs = ['pointermove', 'pointerdown', 'keydown', 'scroll', 'touchstart'];
    inputs.forEach((name) => view.addEventListener(name, active, { passive: true }));
    const hidden = (): void => { if (this.document.visibilityState === 'hidden') this.flush(); };
    this.document.addEventListener('visibilitychange', hidden);
    view.addEventListener('pagehide', hidden);
    const timer = view.setInterval(() => this.tick(), 1000);

    this.enter(this.router.url);
    const navigation = this.router.events
      .pipe(filter((e): e is NavigationEnd => e instanceof NavigationEnd))
      .subscribe((e) => this.enter(e.urlAfterRedirects));

    this.destroyRef.onDestroy(() => {
      view.clearInterval(timer);
      navigation.unsubscribe();
      inputs.forEach((name) => view.removeEventListener(name, active));
      this.document.removeEventListener('visibilitychange', hidden);
      view.removeEventListener('pagehide', hidden);
    });
  }

  private enter(url: string): void {
    const path = url.split(/[?#]/)[0];
    if (path === this.path) return;
    this.flush();
    this.path = path;
    this.counted = false;
    this.lastInput = Date.now();
  }

  /** Adds a second to the page and to whichever section fills the middle of the screen. */
  private tick(): void {
    if (this.document.visibilityState !== 'visible' || Date.now() - this.lastInput > IDLE_MS) return;
    this.seconds++;
    const view = this.document.defaultView!;
    const section = this.document.elementFromPoint(view.innerWidth / 2, view.innerHeight / 2)?.closest('main section');
    const name = section?.querySelector('h1, h2, h3')?.textContent?.replace(/\s+/g, ' ').trim().slice(0, 120);
    if (name) this.sections.set(name, (this.sections.get(name) ?? 0) + 1);
  }

  private flush(): void {
    const view = this.document.defaultView!;
    if (!this.path || PRIVATE.test(this.path) || (this.counted && !this.seconds)) return;
    const body = {
      visit: this.visitId(),
      path: this.path,
      view: !this.counted,
      seconds: Math.min(this.seconds, 3600),
      timezone: Intl.DateTimeFormat().resolvedOptions().timeZone,
      mobile: view.innerWidth < 768,
      sections: [...this.sections].slice(0, 30).map(([name, seconds]) => ({ name, seconds: Math.min(seconds, 3600) })),
    };
    view.navigator.sendBeacon?.('/api/track', new Blob([JSON.stringify(body)], { type: 'application/json' }));
    this.counted = true;
    this.seconds = 0;
    this.sections.clear();
  }

  /** A random id that lasts for one browser tab. */
  private visitId(): string {
    const make = (): string =>
      '10000000-1000-4000-8000-100000000000'.replace(/[018]/g, (c) =>
        (Number(c) ^ (crypto.getRandomValues(new Uint8Array(1))[0] & (15 >> (Number(c) / 4)))).toString(16));
    try {
      const saved = sessionStorage.getItem('mt-visit') ?? make();
      sessionStorage.setItem('mt-visit', saved);
      return saved;
    } catch {
      return (this.fallbackId ??= make());
    }
  }
  private fallbackId?: string;
}
