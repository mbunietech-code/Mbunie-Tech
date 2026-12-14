import { ChangeDetectionStrategy, Component, computed, input } from '@angular/core';
import { BRAND_ICON_PATHS } from '../../../data/brand-icons';
import type { BrandIconName } from '../../../models/site.model';

/** Renders an inlined brand mark (Lucide no longer ships brand icons). */
@Component({
  selector: 'nx-social-icon',
  changeDetection: ChangeDetectionStrategy.OnPush,
  host: { class: 'nx-icon' },
  template: `
    <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" class="h-full w-full">
      <path [attr.d]="path()" />
    </svg>
  `,
})
export class NxSocialIcon {
  readonly name = input.required<BrandIconName>();
  readonly path = computed(() => BRAND_ICON_PATHS[this.name()]);
}
