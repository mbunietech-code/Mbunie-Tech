import { ChangeDetectionStrategy, Component, DestroyRef, computed, effect, inject, signal } from '@angular/core';
import { NavigationEnd, Router, RouterLink } from '@angular/router';
import { takeUntilDestroyed } from '@angular/core/rxjs-interop';
import { filter } from 'rxjs';
import { ButtonDirective } from '../../core/directives/button.directive';
import { NxIcon } from '../../shared/components/nx-icon/nx-icon';
import { NxLogo } from '../../shared/components/logo/logo';
import { NAV_ITEMS, CONTACT_INFO, BRAND } from '../../data/site.data';
import { ThemeService } from '../../core/services/theme.service';
import { LanguageService } from '../../core/i18n/language.service';
import { ClientAuthService } from '../../core/services/client-auth.service';

@Component({
  selector: 'nx-navbar',
  imports: [RouterLink, ButtonDirective, NxIcon, NxLogo],
  changeDetection: ChangeDetectionStrategy.OnPush,
  templateUrl: './navbar.html',
})
export class NxNavbar {
  private readonly router = inject(Router);
  private readonly destroyRef = inject(DestroyRef);
  protected readonly theme = inject(ThemeService);
  protected readonly auth = inject(ClientAuthService);
  protected readonly language = inject(LanguageService);

  protected readonly navItems = NAV_ITEMS;
  protected readonly brandName = BRAND.name;
  protected readonly contact = CONTACT_INFO;
  protected readonly open = signal(false);
  protected readonly scrolled = signal(false);
  protected readonly url = signal(this.router.url);

  constructor() {
    // Nothing here applies while the page is prerendered at build time.
    if (typeof window === 'undefined') return;

    const onScroll = (): void => this.scrolled.set(window.scrollY > 12);
    onScroll();
    window.addEventListener('scroll', onScroll, { passive: true });
    this.destroyRef.onDestroy(() => window.removeEventListener('scroll', onScroll));

    const onKeyDown = (event: KeyboardEvent): void => {
      if (event.key === 'Escape') this.close();
    };
    window.addEventListener('keydown', onKeyDown);
    this.destroyRef.onDestroy(() => window.removeEventListener('keydown', onKeyDown));

    this.router.events
      .pipe(
        filter((event): event is NavigationEnd => event instanceof NavigationEnd),
        takeUntilDestroyed(this.destroyRef),
      )
      .subscribe((event) => {
        this.url.set(event.urlAfterRedirects);
        this.close();
      });

    // Lock background scroll while the mobile sheet is open.
    effect(() => {
      document.body.style.overflow = this.open() ? 'hidden' : '';
    });
    this.destroyRef.onDestroy(() => {
      document.body.style.overflow = '';
    });
  }

  protected toggle(): void {
    this.open.update((value) => !value);
  }

  protected close(): void {
    this.open.set(false);
  }

  protected isActive(path: string): boolean {
    const current = this.url();
    if (path === '/') return current === '/';
    return current === path || current.startsWith(`${path}/`);
  }
}
