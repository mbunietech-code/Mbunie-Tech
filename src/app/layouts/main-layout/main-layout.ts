import { ChangeDetectionStrategy, Component } from '@angular/core';
import { RouterOutlet } from '@angular/router';
import { NxFooter } from '../footer/footer';
import { NxNavbar } from '../navbar/navbar';

/** App shell: persistent navigation, routed page content, global footer. */
@Component({
  selector: 'nx-main-layout',
  imports: [RouterOutlet, NxNavbar, NxFooter],
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `
    <a href="#main-content" class="nx-skip-link">Skip to main content</a>
    <nx-navbar />
    <main id="main-content" class="min-h-screen">
      <router-outlet />
    </main>
    <nx-footer />
  `,
})
export class MainLayout {}
