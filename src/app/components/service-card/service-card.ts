import { ChangeDetectionStrategy, Component, computed, input } from '@angular/core';
import { RouterLink } from '@angular/router';
import { serviceStyle } from '../../core/service-colors';
import type { Service } from '../../models/service.model';
import { NxIcon } from '../../shared/components/nx-icon/nx-icon';

/** Service tile used on the home overview. Each service carries its own colour. */
@Component({
  selector: 'nx-service-card',
  imports: [RouterLink, NxIcon],
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `
    <a
      [routerLink]="['/services', service().slug]"
      [style]="style()"
      class="nx-svc-card group flex h-full flex-col rounded-lg p-7"
    >
      <span class="nx-svc-icon inline-flex h-12 w-12 items-center justify-center rounded-lg">
        <nx-icon [name]="service().icon" [size]="22" />
      </span>

      <h3 class="nx-h4 nx-clamp-title mt-6 text-white">{{ service().title }}</h3>
      <p class="nx-clamp mt-3 mb-auto text-sm leading-relaxed text-mist-300">{{ service().summary }}</p>

      <span class="nx-svc-link mt-6 inline-flex items-center gap-2 text-sm font-bold">
        Learn more
        <nx-icon name="arrowRight" [size]="15" />
      </span>
    </a>
  `,
})
export class ServiceCard {
  readonly service = input.required<Service>();
  readonly index = input(0);
  protected readonly style = computed(() => serviceStyle(this.index()));
}
