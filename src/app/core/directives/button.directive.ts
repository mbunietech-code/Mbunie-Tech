import { Directive, input } from '@angular/core';

export type ButtonVariant = 'primary' | 'outline' | 'on-dark' | 'ghost-dark' | 'ghost-light';
export type ButtonSize = 'sm' | 'md';

/**
 * Attribute directive that dresses any `<a>` or `<button>` with the shared
 * button design system. Extra classes on the element are preserved.
 *
 * @example
 * <a nxButton="primary" routerLink="/services">Explore our services</a>
 * <button nxButton="ghost-light" nxButtonSize="sm">Cancel</button>
 */
@Directive({
  selector: '[nxButton]',
  host: {
    class: 'nx-btn',
    '[class.nx-btn--primary]': 'variant() === "primary"',
    '[class.nx-btn--outline]': 'variant() === "outline"',
    '[class.nx-btn--on-dark]': 'variant() === "on-dark"',
    '[class.nx-btn--ghost-dark]': 'variant() === "ghost-dark"',
    '[class.nx-btn--ghost-light]': 'variant() === "ghost-light"',
    '[class.nx-btn--sm]': 'size() === "sm"',
  },
})
export class ButtonDirective {
  readonly variant = input<ButtonVariant>('primary', { alias: 'nxButton' });
  readonly size = input<ButtonSize>('md', { alias: 'nxButtonSize' });
}

/**
 * Text link with a sliding arrow. Usage: `<a nxLink routerLink="/about">`.
 */
@Directive({
  selector: '[nxLink]',
  host: {
    class: 'nx-link',
  },
})
export class LinkDirective {}
