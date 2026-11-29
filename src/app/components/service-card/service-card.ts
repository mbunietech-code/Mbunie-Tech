import { ChangeDetectionStrategy, Component, input } from '@angular/core';
import { RouterLink } from '@angular/router';
import type { Service } from '../../models/service.model';
import { NxIcon } from '../../shared/components/nx-icon/nx-icon';

/** Service tile used on the home overview and the services page index. */
@Component({
  selector: 'nx-service-card',
  imports: [RouterLink, NxIcon],
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `
    <a [routerLink]="['/services']" [fragment]="service().slug" class="nx-card-dark group flex h-full flex-col rounded-2xl p-7">
      <span
        class="inline-flex h-12 w-12 items-center justify-center rounded-xl border border-white/10 bg-white/5 text-brand-400 transition-all duration-500 group-hover:border-brand-400/50 group-hover:bg-brand-500/15 group-hover:text-brand-300"
      >
        <nx-icon [name]="service().icon" [size]="22" />
      </span>

      <h3 class="nx-h4 mt-6 text-white">{{ service().title }}</h3>
      <p class="mt-3 flex-1 text-sm leading-relaxed text-mist-400">{{ service().summary }}</p>

      <span class="nx-link mt-6 text-sm">
        Learn more
        <nx-icon name="arrowRight" [size]="15" />
      </span>
    </a>
  `,
})
export class ServiceCard {
  readonly service = input.required<Service>();
}
