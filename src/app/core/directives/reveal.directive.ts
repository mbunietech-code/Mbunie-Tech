import { Directive, computed, ElementRef, OnDestroy, OnInit, inject, input } from '@angular/core';
import { animate } from 'motion';

export type RevealVariant = 'up' | 'left' | 'right' | 'fade' | 'scale';

const EASE = [0.16, 1, 0.3, 1] as const;

const FROM_TRANSFORM: Record<RevealVariant, string> = {
  up: 'translate3d(0, 30px, 0)',
  left: 'translate3d(-34px, 0, 0)',
  right: 'translate3d(34px, 0, 0)',
  scale: 'scale(0.96)',
  fade: 'none',
};

function prefersReducedMotion(): boolean {
  return typeof window !== 'undefined' && typeof window.matchMedia === 'function'
    ? window.matchMedia('(prefers-reduced-motion: reduce)').matches
    : false;
}

/**
 * Scroll-triggered reveal, driven by Motion (`motion` package) with an
 * IntersectionObserver. Respects `prefers-reduced-motion` and always falls
 * back to an immediately visible element so content can never stay hidden.
 *
 * @example
 * <section nxReveal nxRevealDelay="120">…</section>
 */
@Directive({
  selector: '[nxReveal]',
  host: {
    '[attr.data-reveal]': 'variant()',
  },
})
export class RevealDirective implements OnInit, OnDestroy {
  private readonly el = inject<ElementRef<HTMLElement>>(ElementRef);
  private observer: IntersectionObserver | null = null;
  private fallbackTimer: ReturnType<typeof setTimeout> | null = null;
  private revealed = false;

  /** Direction/shape of the entrance. A bare `nxReveal` defaults to `up`. */
  readonly variant = input<RevealVariant | ''>('up', { alias: 'nxReveal' });

  /** Stagger delay in milliseconds. */
  readonly delay = input(0, {
    alias: 'nxRevealDelay',
    transform: (value: string | number) => Number(value) || 0,
  });

  /** Duration in milliseconds. */
  readonly duration = input(800, {
    alias: 'nxRevealDuration',
    transform: (value: string | number) => Number(value) || 800,
  });

  private readonly effectiveVariant = computed<RevealVariant>(() => this.variant() || 'up');

  ngOnInit(): void {
    const el = this.el.nativeElement;

    if (prefersReducedMotion() || typeof IntersectionObserver === 'undefined') {
      this.showImmediately(el);
      return;
    }

    this.observer = new IntersectionObserver(
      (entries) => {
        for (const entry of entries) {
          if (entry.isIntersecting) {
            this.reveal();
            break;
          }
        }
      },
      { threshold: 0.1, rootMargin: '0px 0px -6% 0px' },
    );

    this.observer.observe(el);
  }

  ngOnDestroy(): void {
    this.observer?.disconnect();
    this.observer = null;
    if (this.fallbackTimer) clearTimeout(this.fallbackTimer);
  }

  private reveal(): void {
    if (this.revealed) return;
    this.revealed = true;
    this.observer?.disconnect();

    const el = this.el.nativeElement;
    const variant = this.effectiveVariant();

    try {
      animate(
        el,
        {
          opacity: [0, 1],
          transform: [FROM_TRANSFORM[variant], 'none'],
        },
        {
          duration: this.duration() / 1000,
          delay: this.delay() / 1000,
          ease: EASE,
        },
      );
    } catch {
      this.showImmediately(el);
      return;
    }

    // Safety net: if Motion silently fails (no WAAPI, detached node, …),
    // force the final state once the animation should have finished.
    this.fallbackTimer = setTimeout(() => {
      el.style.opacity = '1';
      el.style.transform = 'none';
      this.fallbackTimer = null;
    }, this.duration() + this.delay() + 150);
  }

  private showImmediately(el: HTMLElement): void {
    el.style.opacity = '1';
    el.style.transform = 'none';
  }
}
