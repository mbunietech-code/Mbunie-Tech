import { ChangeDetectionStrategy, Component, DestroyRef, ElementRef, inject, signal, viewChild } from '@angular/core';
import { takeUntilDestroyed } from '@angular/core/rxjs-interop';
import { NavigationEnd, Router, RouterLink, RouterOutlet } from '@angular/router';
import { filter } from 'rxjs';
import { NxFooter } from '../footer/footer';
import { NxNavbar } from '../navbar/navbar';
import { NxWhatsappButton } from '../../shared/components/whatsapp-button/whatsapp-button';
import { NxIcon } from '../../shared/components/nx-icon/nx-icon';
import { CONTACT_INFO } from '../../data/site.data';
import { VisitTracker } from '../../core/analytics/visit-tracker';

/** App shell: navigation, routed content, footer, reading progress and a quick-action rail. */
@Component({
  selector: 'nx-main-layout',
  imports: [RouterOutlet, RouterLink, NxFooter, NxNavbar, NxWhatsappButton, NxIcon],
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `
    <a href="#main-content" class="nx-skip-link">Skip to main content</a>
    <div class="nx-progress" [style.transform]="'scaleX(' + progress() + ')'" aria-hidden="true"></div>
    <nx-navbar />
    <main id="main-content" class="min-h-screen">
      <router-outlet />
    </main>
    <nx-footer />

    <!-- Quick actions, pinned to the right edge on large screens -->
    <nav
      #rail
      class="fixed right-0 top-1/2 z-40 hidden -translate-y-1/2 flex-col overflow-hidden rounded-l-lg transition-colors duration-300 lg:flex print:hidden"
      [class.bg-white]="onDark()"
      [class.text-ink-800]="onDark()"
      [class.bg-ink-700]="!onDark()"
      [class.text-white]="!onDark()"
      aria-label="Quick actions"
    >
      @for (action of actions; track action.label) {
        @if (action.link) {
          <a
            [routerLink]="action.link"
            class="flex h-11 w-11 items-center justify-center text-inherit transition-colors hover:bg-brand-400 hover:text-ink-950"
            [attr.aria-label]="action.label"
            [title]="action.label"
          >
            <nx-icon [name]="action.icon" [size]="18" />
          </a>
        } @else {
          <a
            [href]="action.href"
            class="flex h-11 w-11 items-center justify-center text-inherit transition-colors hover:bg-brand-400 hover:text-ink-950"
            [attr.aria-label]="action.label"
            [title]="action.label"
          >
            <nx-icon [name]="action.icon" [size]="18" />
          </a>
        }
      }
      @if (progress() > 0.08) {
        <button
          type="button"
          class="flex h-11 w-11 items-center justify-center border-t transition-colors hover:bg-brand-400 hover:text-ink-950"
          [class.border-mist-200]="onDark()"
          [class.border-white/25]="!onDark()"
          aria-label="Back to top"
          title="Back to top"
          (click)="toTop()"
        >
          <nx-icon name="arrowUpRight" [size]="18" class="-rotate-45" />
        </button>
      }
    </nav>
    <nx-whatsapp-button />
  `,
})
export class MainLayout {
  protected readonly progress = signal(0);
  /** True while the page behind the quick-action rail is dark (navy / blue). */
  protected readonly onDark = signal(true);
  private readonly rail = viewChild<ElementRef<HTMLElement>>('rail');
  private readonly router = inject(Router);
  protected readonly actions = [
    { label: 'Email us', icon: 'mail' as const, href: 'mailto:' + CONTACT_INFO.email, link: null },
    { label: 'Call us', icon: 'phone' as const, href: 'tel:' + CONTACT_INFO.phone.replace(/\s+/g, ''), link: null },
    { label: 'Our products', icon: 'monitor' as const, href: null, link: '/products' },
    { label: 'Start a project', icon: 'message' as const, href: null, link: '/contact' },
  ];

  constructor() {
    // Nothing here applies while the page is prerendered at build time.
    if (typeof window === 'undefined') return;

    const update = (): void => {
      const max = document.documentElement.scrollHeight - window.innerHeight;
      this.progress.set(max > 0 ? Math.min(1, window.scrollY / max) : 0);
    };
    let frame = 0;
    const onScroll = (): void => {
      update();
      cancelAnimationFrame(frame);
      frame = requestAnimationFrame(() => this.sampleBackground());
    };
    window.addEventListener('scroll', onScroll, { passive: true });
    window.addEventListener('resize', onScroll, { passive: true });
    inject(DestroyRef).onDestroy(() => {
      cancelAnimationFrame(frame);
      window.removeEventListener('scroll', onScroll);
      window.removeEventListener('resize', onScroll);
    });
    // Pages change what sits behind the rail, so re-check after each navigation and first paint.
    this.router.events
      .pipe(
        filter((event) => event instanceof NavigationEnd),
        takeUntilDestroyed(),
      )
      .subscribe(() => setTimeout(() => this.sampleBackground(), 350));
    setTimeout(() => this.sampleBackground(), 350);
    // Lazy pages and entrance animations settle after navigation, so keep the check cheap and frequent.
    const timer = setInterval(() => this.sampleBackground(), 400);
    this.pointerEffects();
    inject(VisitTracker).start();
    inject(DestroyRef).onDestroy(() => clearInterval(timer));
  }

  /**
   * Pointer-driven polish for mouse users: a soft light that follows the cursor across cards,
   * and a slight tilt on the hero artwork. Skipped for touch and for reduced motion.
   */
  private pointerEffects(): void {
    const fine = window.matchMedia('(hover: hover) and (pointer: fine)').matches;
    const calm = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (!fine || calm) return;
    let frame = 0;
    const onMove = (event: PointerEvent): void => {
      cancelAnimationFrame(frame);
      frame = requestAnimationFrame(() => {
        const card = (event.target as HTMLElement | null)?.closest<HTMLElement>('.nx-card, .nx-card-dark');
        if (card) {
          const box = card.getBoundingClientRect();
          card.style.setProperty('--mx', `${event.clientX - box.left}px`);
          card.style.setProperty('--my', `${event.clientY - box.top}px`);
        }
        const tilt = document.querySelector<HTMLElement>('[data-tilt]');
        if (tilt) {
          tilt.style.setProperty('--tx', String(((event.clientX / window.innerWidth) * 2 - 1).toFixed(3)));
          tilt.style.setProperty('--ty', String(((event.clientY / window.innerHeight) * 2 - 1).toFixed(3)));
        }
      });
    };
    window.addEventListener('pointermove', onMove, { passive: true });
    inject(DestroyRef).onDestroy(() => {
      cancelAnimationFrame(frame);
      window.removeEventListener('pointermove', onMove);
    });
  }

  /** Reads the first opaque background found behind the rail and picks the rail's colours to contrast with it. */
  private sampleBackground(): void {
    const rail = this.rail()?.nativeElement;
    if (!rail) return;
    const box = rail.getBoundingClientRect();
    const x = Math.max(0, Math.min(window.innerWidth - 1, box.left - 4));
    const y = box.top + box.height / 2;
    for (const el of document.elementsFromPoint(x, y)) {
      if (rail.contains(el)) continue;
      const css = getComputedStyle(el).backgroundColor;
      const match = css.match(/(rgba?|color)\(([^)]+)\)/);
      if (!match) continue;
      const nums = match[2].replace('srgb', '').split(/[ ,/]+/).filter(Boolean).map(Number);
      const scale = match[1] === 'color' ? 255 : 1; // color(srgb 1 1 1) uses 0..1
      const [r, g, b] = nums.slice(0, 3).map((n) => n * scale);
      const a = nums[3] ?? 1;
      if (a < 0.6) continue;
      const lin = (v: number): number => {
        const c = v / 255;
        return c <= 0.03928 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4;
      };
      const luminance = 0.2126 * lin(r) + 0.7152 * lin(g) + 0.0722 * lin(b);
      this.onDark.set(luminance < 0.4);
      return;
    }
  }

  protected toTop(): void {
    window.scrollTo({ top: 0, behavior: 'smooth' });
  }
}
