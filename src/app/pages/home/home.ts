import { ChangeDetectionStrategy, Component } from '@angular/core';
import { NxCtaBand } from '../../shared/components/cta-band/cta-band';
import { FeaturedProjectsSection } from './sections/featured-projects/featured-projects';
import { HeroSection } from './sections/hero/hero';
import { IntroSection } from './sections/intro/intro';
import { ProcessSection } from './sections/process/process';
import { ServicesOverviewSection } from './sections/services-overview/services-overview';
import { StatsSection } from './sections/stats/stats';
import { TestimonialsSection } from './sections/testimonials/testimonials';
import { WhyUsSection } from './sections/why-us/why-us';

@Component({
  selector: 'nx-home-page',
  imports: [
    HeroSection,
    IntroSection,
    ServicesOverviewSection,
    WhyUsSection,
    FeaturedProjectsSection,
    ProcessSection,
    StatsSection,
    TestimonialsSection,
    NxCtaBand,
  ],
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `
    <nx-home-hero />
    <nx-home-intro />
    <nx-services-overview />
    <nx-why-us />
    <nx-featured-projects />
    <nx-home-process />
    <nx-home-stats />
    <nx-home-testimonials />
    <nx-cta-band
      eyebrow="Start a conversation"
      title="Tell us what you are building"
      description="A 30-minute call is enough for us to tell you whether we are the right team — and what it would take."
      primaryLabel="Get in touch"
      secondaryLabel="See our projects"
    />
  `,
})
export class HomePage {}
