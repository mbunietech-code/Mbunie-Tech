import { ChangeDetectionStrategy, Component } from '@angular/core';
import { NxCtaBand } from '../../shared/components/cta-band/cta-band';
import { ClientsSection } from './sections/clients/clients';
import { FaqSection } from './sections/faq/faq';
import { FeaturedProjectsSection } from './sections/featured-projects/featured-projects';
import { HeroSection } from './sections/hero/hero';
import { IntroSection } from './sections/intro/intro';
import { ProcessSection } from './sections/process/process';
import { ServicesOverviewSection } from './sections/services-overview/services-overview';
import { StatsSection } from './sections/stats/stats';
import { TestimonialsSection } from './sections/testimonials/testimonials';
import { WhyUsSection } from './sections/why-us/why-us';
import { HOME } from '../../data/page-content.data';

@Component({
  selector: 'nx-home-page',
  imports: [
    HeroSection,
    ClientsSection,
    IntroSection,
    ServicesOverviewSection,
    WhyUsSection,
    FeaturedProjectsSection,
    ProcessSection,
    StatsSection,
    TestimonialsSection,
    FaqSection,
    NxCtaBand,
  ],
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `
    <nx-home-hero />
    <nx-home-clients />
    @if (home.intro.visible) {
      <nx-home-intro />
    }
    @if (home.services.visible) {
      <nx-services-overview />
    }
    @if (home.why.visible) {
      <nx-why-us />
    }
    @if (home.featured.visible) {
      <nx-featured-projects />
    }
    @if (home.process.visible) {
      <nx-home-process />
    }
    @if (home.stats.visible) {
      <nx-home-stats />
    }
    @if (home.testimonials.visible) {
      <nx-home-testimonials />
    }
    <nx-home-faq />
    @if (home.cta.visible) {
      <nx-cta-band
        [title]="home.cta.title"
        [description]="home.cta.description"
        [primaryLabel]="home.cta.primaryLabel"
        [secondaryLabel]="home.cta.secondaryLabel"
      />
    }
  `,
})
export class HomePage {
  protected readonly home = HOME;
}
