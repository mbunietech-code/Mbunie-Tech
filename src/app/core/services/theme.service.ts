import { DOCUMENT, Injectable, effect, inject, signal } from '@angular/core';

export type ThemeMode = 'dark' | 'light';

const STORAGE_KEY = 'nx-theme';

/**
 * Public-site colour mode. The existing navy theme is `dark` (the default);
 * `light` swaps the dark bands for white surfaces. The preference is stored
 * locally and applied to <html data-theme="…">, which the light-mode styles in
 * `styles.css` key off. Admin pages are outside that scope and keep their look.
 */
@Injectable({ providedIn: 'root' })
export class ThemeService {
  private readonly document = inject(DOCUMENT);
  readonly mode = signal<ThemeMode>(this.initialMode());

  constructor() {
    effect(() => {
      const mode = this.mode();
      const root = this.document.documentElement;
      root.setAttribute('data-theme', mode);
      root.style.colorScheme = mode;

      const meta = this.document.querySelector<HTMLMetaElement>('meta[name="theme-color"]');
      meta?.setAttribute('content', mode === 'light' ? '#ffffff' : '#021d44');

      try {
        localStorage.setItem(STORAGE_KEY, mode);
      } catch {
        /* Storage can be blocked (private mode); the in-memory toggle still works. */
      }
    });
  }

  toggle(): void {
    this.mode.update((mode) => (mode === 'dark' ? 'light' : 'dark'));
  }

  private initialMode(): ThemeMode {
    const attr = this.document.documentElement.getAttribute('data-theme');
    if (attr === 'light' || attr === 'dark') return attr;
    try {
      const stored = localStorage.getItem(STORAGE_KEY);
      if (stored === 'light' || stored === 'dark') return stored;
    } catch {
      /* ignore */
    }
    return 'dark';
  }
}
