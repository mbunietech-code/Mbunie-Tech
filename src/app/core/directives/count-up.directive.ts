import { Directive, ElementRef, OnDestroy, OnInit, inject, input } from '@angular/core';
import { animate } from 'motion';

function prefersReducedMotion(): boolean {
  return typeof window !== 'undefined' && typeof window.matchMedia === 'function'
    ? window.matchMedia('(prefers-reduced-motion: reduce)').matches
    : false;
}

/**
 * Animates a number from 0 to its target when scrolled into view.
 * The element's text content is owned by this directive, so keep the
 * element empty (or set a static fallback value for no-JS rendering).
 *
 * @example
 * <span nxCountUp="148" nxCountSuffix="+">0</span>
 */
@Directive({
  selector: '[nxCountUp]',
})
export class CountUpDirective implements OnInit, OnDestroy {
  private readonly el = inject<ElementRef<HTMLElement>>(ElementRef);
  private observer: IntersectionObserver | null = null;
  private controls: { stop: () => void } | null = null;
  private started = false;

  readonly target = input.required<number, string | number>({
    alias: 'nxCountUp',
    transform: (value: string | number) => Number(value) || 0,
  });

  readonly prefix = input('', { alias: 'nxCountPrefix' });
  readonly suffix = input('', { alias: 'nxCountSuffix' });
  readonly duration = input(1700, {
    alias: 'nxCountDuration',
    transform: (value: string | number) => Number(value) || 1700,
  });

  ngOnInit(): void {
    const el = this.el.nativeElement;
    const target = this.target();

    if (prefersReducedMotion() || typeof IntersectionObserver === 'undefined') {
      this.render(target);
      return;
    }

    this.render(0);

    this.observer = new IntersectionObserver(
      (entries) => {
        for (const entry of entries) {
          if (entry.isIntersecting) {
            this.run();
            break;
          }
        }
      },
      { threshold: 0.4 },
    );

    this.observer.observe(el);
  }

  ngOnDestroy(): void {
    this.observer?.disconnect();
    this.observer = null;
    this.controls?.stop();
  }

  private run(): void {
    if (this.started) return;
    this.started = true;
    this.observer?.disconnect();

    const target = this.target();

    try {
      this.controls = animate(0, target, {
        duration: this.duration() / 1000,
        ease: [0.16, 1, 0.3, 1],
        onUpdate: (value: number) => this.render(Math.round(value)),
      }) as { stop: () => void };
    } catch {
      this.render(target);
      return;
    }

    // Safety net if the animation engine never runs.
    setTimeout(() => this.render(target), this.duration() + 250);
  }

  private render(value: number): void {
    const formatted = new Intl.NumberFormat('en-US').format(value);
    this.el.nativeElement.textContent = `${this.prefix()}${formatted}${this.suffix()}`;
  }
}
