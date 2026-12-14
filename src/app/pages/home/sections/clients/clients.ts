import { ChangeDetectionStrategy, Component } from '@angular/core';
import { CLIENT_LOGOS } from '../../../../data/site.data';

/**
 * Trust strip under the hero. The list is managed from the admin "Clients"
 * section and is hidden automatically when no clients are configured.
 */
@Component({
  selector: 'nx-home-clients',
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `
    @if (clients.length) {
      <section class="relative overflow-hidden border-t border-white/10 bg-ink-950 py-7" aria-label="Clients">
        <div class="nx-container">
          <p class="text-center text-[0.68rem] font-bold uppercase tracking-[0.18em] text-mist-400">
            Trusted by product and engineering teams across East Africa
          </p>
          <div class="nx-marquee-mask relative mt-5 overflow-hidden">
            <div class="nx-marquee">
              @for (pass of [0, 1]; track pass) {
                <div class="flex shrink-0 items-center gap-16" [attr.aria-hidden]="pass === 1 ? 'true' : null">
                  @for (client of clients; track client) {
                    <span class="whitespace-nowrap font-display text-lg font-semibold tracking-tight text-mist-300 sm:text-xl">
                      {{ client }}
                    </span>
                  }
                </div>
              }
            </div>
          </div>
        </div>
      </section>
    }
  `,
})
export class ClientsSection {
  protected readonly clients = CLIENT_LOGOS;
}
