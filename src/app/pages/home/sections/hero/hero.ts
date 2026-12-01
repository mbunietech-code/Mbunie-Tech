import { ChangeDetectionStrategy, Component } from '@angular/core';
import { RouterLink } from '@angular/router';
import { ButtonDirective } from '../../../../core/directives/button.directive';
import { NxIcon } from '../../../../shared/components/nx-icon/nx-icon';
import { NxTechVisual } from '../../../../shared/components/tech-visual/tech-visual';
import { BRAND, CLIENT_LOGOS, STATS } from '../../../../data/site.data';
import { HOME } from '../../../../data/page-content.data';

@Component({
  selector: 'nx-home-hero',
  imports: [RouterLink, ButtonDirective, NxIcon, NxTechVisual],
  changeDetection: ChangeDetectionStrategy.OnPush,
  templateUrl: './hero.html',
})
export class HeroSection {
  protected readonly t = HOME.hero;
  protected readonly brand = BRAND;
  protected readonly stats = STATS;
  protected readonly clients = CLIENT_LOGOS;
}
