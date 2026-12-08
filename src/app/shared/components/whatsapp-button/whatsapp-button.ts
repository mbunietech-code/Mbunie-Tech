import { ChangeDetectionStrategy, Component, inject } from '@angular/core';
import { RouterLink } from '@angular/router';
import { ContentService } from '../../../core/services/content.service';
import { WHATSAPP } from '../../../data/page-content.data';
import { NxIcon } from '../nx-icon/nx-icon';

/** Floating chat button. Falls back to the contact page until a number is set. */
@Component({
  selector: 'nx-whatsapp-button',
  imports: [RouterLink, NxIcon],
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `
    @if (settings.enabled) {
      @if (link) {
        <a [href]="link" target="_blank" rel="noopener noreferrer" [class]="classes" aria-label="Chat with us on WhatsApp">
          <nx-icon name="chat" [size]="22" />
          <span class="hidden sm:inline">{{ settings.label }}</span>
        </a>
      } @else {
        <a routerLink="/contact" [class]="classes" aria-label="Contact us">
          <nx-icon name="chat" [size]="22" />
          <span class="hidden sm:inline">{{ settings.label }}</span>
        </a>
      }
    }
  `,
})
export class NxWhatsappButton {
  protected readonly settings = WHATSAPP;
  protected readonly link = inject(ContentService).whatsappLink();
  protected readonly classes =
    'nx-pulse fixed bottom-5 right-5 lg:right-14 z-40 flex h-14 min-w-14 items-center justify-center gap-2 rounded-lg bg-[#128c4a] px-4 text-sm font-semibold text-white transition-colors hover:bg-[#0f773f] print:hidden';
}
