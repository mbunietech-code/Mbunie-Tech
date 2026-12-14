import { ChangeDetectionStrategy, Component } from '@angular/core';
import { RouterLink } from '@angular/router';
import { NxLogo } from '../../shared/components/logo/logo';
import { NxSocialIcon } from '../../shared/components/nx-social-icon/nx-social-icon';
import { BRAND, CONTACT_INFO, FOOTER_COLUMNS, SOCIAL_LINKS } from '../../data/site.data';
import { SERVICES } from '../../data/services.data';
import { CAREERS_PAGE, FOOTER_TEXT, IDEAS_PAGE } from '../../data/page-content.data';

@Component({
  selector: 'nx-footer',
  imports: [RouterLink, NxLogo, NxSocialIcon],
  changeDetection: ChangeDetectionStrategy.OnPush,
  templateUrl: './footer.html',
})
export class NxFooter {
  protected readonly text = FOOTER_TEXT;
  protected readonly brand = BRAND;
  protected readonly contact = CONTACT_INFO;
  protected readonly columns = FOOTER_COLUMNS;
  protected readonly socials = SOCIAL_LINKS;
  protected readonly services = SERVICES;
  protected readonly year = new Date().getFullYear();
  protected readonly phoneHref = `tel:${CONTACT_INFO.phone.replace(/[^\d+]/g, '')}`;
  protected readonly careersEnabled = CAREERS_PAGE.enabled;
  protected readonly ideasEnabled = IDEAS_PAGE.enabled;
}
