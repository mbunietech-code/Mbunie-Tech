import { ChangeDetectionStrategy, Component } from '@angular/core';
import { RevealDirective } from '../../core/directives/reveal.directive';
import { APPROACH, CORE_VALUES, STORY_MILESTONES } from '../../data/site.data';
import { TEAM } from '../../data/team.data';
import { TeamCard } from '../../components/team-card/team-card';
import { NxIcon } from '../../shared/components/nx-icon/nx-icon';
import { NxPageHero } from '../../shared/components/page-hero/page-hero';
import { NxSectionHeading } from '../../shared/components/section-heading/section-heading';
import { NxCtaBand } from '../../shared/components/cta-band/cta-band';
import { NxTechVisual } from '../../shared/components/tech-visual/tech-visual';
import { ABOUT } from '../../data/page-content.data';

@Component({
  selector: 'nx-about-page',
  imports: [RevealDirective, TeamCard, NxIcon, NxPageHero, NxSectionHeading, NxCtaBand, NxTechVisual],
  changeDetection: ChangeDetectionStrategy.OnPush,
  templateUrl: './about.html',
})
export class AboutPage {
  protected readonly t = ABOUT;
  protected readonly milestones = STORY_MILESTONES;
  protected readonly values = CORE_VALUES;
  protected readonly approach = APPROACH;
  protected readonly team = TEAM;
}
