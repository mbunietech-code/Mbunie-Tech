/**
 * Wording of the pages. These are the built-in defaults: the admin system can
 * override any of them at runtime (see core/content/load-site-content.ts).
 */
export const HOME = {
  hero: {
    titleStart: 'We build the technology your',
    titleHighlight: 'business runs on.',
    subtitle:
      'MbunieTech designs, builds and manages web, mobile, cloud and data systems for businesses across Tanzania and East Africa.',
    primaryLabel: 'Explore our services',
    primaryLink: '/services',
    secondaryLabel: 'View our work',
    secondaryLink: '/products',
  },
  intro: {
    visible: true,
    title: 'Engineering partners, not vendors',
    description: 'Shipping production software since 2014.',
    body: 'Senior designers and engineers who stay from discovery to hand-over. Small teams, short feedback loops.',
    linkLabel: 'More about MbunieTech',
    highlights: [
      {
        icon: 'users',
        title: 'Senior teams, end to end',
        text: 'The people who scope your project are the people who build it, no hand-off to a junior bench.',
      },
      {
        icon: 'gitBranch',
        title: 'Delivery you can watch',
        text: 'Weekly demos, an open board and a preview environment for every branch you approve.',
      },
      {
        icon: 'shield',
        title: 'Built to be handed over',
        text: 'Tests, documentation and runbooks are part of the definition of done, not an afterthought.',
      },
    ],
  },
  services: {
    visible: true,
    title: 'Capabilities that cover the whole build',
    description: 'Pick one service or let us run the whole product.',
    linkLabel: 'All services',
  },
  why: {
    visible: true,
    title: 'Why teams choose MbunieTech',
    description: 'Clients stay because the work holds up.',
    buttonLabel: 'Talk to our team',
  },
  featured: {
    visible: true,
    title: 'Products we have shipped',
    description: 'Recent work, with the outcomes attached.',
    linkLabel: 'All products',
  },
  process: {
    visible: true,
    title: 'A process built for momentum',
    description: 'Six stages, visible at every step.',
  },
  stats: { visible: true },
  testimonials: {
    visible: true,
    title: 'What working with us feels like',
    description: 'The teams we built with, in their words.',
  },
  cta: {
    visible: true,
    title: 'Tell us what you are building',
    description: 'A 30-minute call tells us whether we are a fit.',
    primaryLabel: 'Get in touch',
    secondaryLabel: 'See our products',
  },
};

export const ABOUT = {
  hero: {
    title: 'We build software that earns its place.',
    description: 'A product engineering studio based in Dar es Salaam, Tanzania.',
  },
  overview: {
    title: 'Three engineers, one stubborn rule',
    description: 'Founded in 2014 on one rule: only ship work we would maintain.',
    body: 'We work with startups and enterprise teams to remove risk, keep momentum and leave the team stronger than we found it.',
    facts: [
      { label: 'Founded', value: '2014' },
      { label: 'Team', value: '42 people' },
      { label: 'Based in', value: 'Dar es Salaam' },
    ],
  },
  mission: {
    title: 'Turn ambitious ideas into software people rely on every day.',
    body: 'We measure ourselves by what happens after launch: adoption, uptime, speed, and whether your team can keep shipping without us.',
  },
  vision: {
    title: 'An industry where clients finally get predictability from software teams.',
    body: 'Clear scope, visible progress, honest trade-offs. Delivery should feel like a partnership with a shared scoreboard, not a black box with an invoice.',
  },
  timelineTitle: 'Twelve years, in five chapters',
  values: { title: 'What we optimise for', description: 'Four principles we hire by and work by.' },
  approach: {
    title: 'How we think about technology',
    description: 'Five habits that shape every engagement.',
  },
  team: {
    title: 'People you will actually work with',
    description: 'You talk to the people building the product.',
  },
  cta: {
    title: 'Bring us the problem you keep postponing',
    description: 'Tell us what is stuck. We will reply with a plan.',
    primaryLabel: 'Start a conversation',
    secondaryLabel: 'Explore services',
  },
};

export const SERVICES_PAGE = {
  hero: { title: 'Six ways we can build with you', description: 'Six practices, one accountable team.' },
  discussLabel: 'Discuss this service',
  relatedLabel: 'See our products',
  cta: {
    title: 'Describe the problem, we will map it to a service',
    description: 'Bring us the constraint and we will bring the options.',
    primaryLabel: 'Get in touch',
    secondaryLabel: 'View our work',
  },
};

export const PROJECTS_PAGE = {
  hero: {
    title: 'Selected work, with the numbers attached',
    description: 'Nine case studies across web, mobile, cloud, data and design.',
  },
  cta: {
    title: 'Let us put a case study like these on your desk',
    description: 'Share the goal and deadline. We will send an honest estimate.',
    primaryLabel: 'Start a project',
    secondaryLabel: 'About MbunieTech',
  },
};

export const PROJECT_DETAIL = {
  challengeTitle: 'Where things stood before we arrived',
  solutionTitle: 'The approach, end to end',
  outcomesTitle: 'Outcomes',
  technologyTitle: 'Technology',
  servicesTitle: 'Services provided',
  buttonLabel: 'Start something similar',
  moreTitle: 'More projects',
  cta: {
    title: 'We can walk you through exactly how this would work for you',
    description: 'Tell us the challenge, we will map the approach.',
    primaryLabel: 'Get in touch',
    secondaryLabel: 'Explore services',
  },
};

export const PRODUCTS_PAGE = {
  hero: { title: 'Our products', description: 'Software built by MbunieTech.' },
  comingSoon: 'Details coming soon.',
  cta: {
    title: 'Need something built for your business?',
    description: 'Tell us what you need and we will reply with next steps.',
    primaryLabel: 'Start a project',
    secondaryLabel: 'View our work',
  },
};

export const CONTACT_PAGE = {
  title: 'Tell us what you are building',
  subtitle: 'One form, one business day.',
  formTitle: 'Send a message',
  formNote: 'Required fields are marked *. We usually reply within one business day.',
  messagePlaceholder: 'What are you building, what is the constraint, and when does it need to be live?',
  consent: 'I agree that MbunieTech may contact me about this enquiry.',
  buttonLabel: 'Send message',
  footnote: 'No newsletters, no third parties, just a reply.',
  successTitle: 'Thanks, your message is in',
  successText: 'A member of the team will reply within one business day.',
};

export const CAREERS_PAGE = {
  enabled: true,
  heroTitle: 'Careers and volunteering',
  heroDescription:
    'Join a senior product engineering team, or volunteer your skills on projects that matter.',
  formTitle: 'Send an application',
  formNote: 'Required fields are marked *. We review every application and reply when there is a fit.',
  consent: 'I agree that the team may store and review my application and CV.',
  successTitle: 'Application received',
  successText: 'Thank you. Our team will review your application and contact you if there is a fit.',
};

export const IDEAS_PAGE = {
  enabled: true,
  heroTitle: 'Have an idea? Tell us about it',
  heroDescription:
    'A product idea, a business problem worth solving, or a partnership in mind — share the short version and we will reply with honest feedback.',
  formTitle: 'Share your idea',
  formNote: 'Required fields are marked *. Please do not include passwords or confidential customer data.',
  consent: 'I agree that the team may contact me about this idea.',
  successTitle: 'Idea received',
  successText: 'Thanks for sharing it. We will review your idea and get back to you if there is a next step.',
};

export const NOT_FOUND = {
  title: 'This page took a different route',
  description: 'That page has moved. These links will get you back on track.',
};

export const NAV_ACTIONS = { ctaLabel: 'Get in touch', mobileCtaLabel: 'Start a project' };

export const FOOTER_TEXT = {
  servicesTitle: 'Services',
  contactTitle: 'Contact',
  rights: 'All rights reserved.',
  note: 'Designed & engineered in Dar es Salaam, Tanzania',
};

export const WHATSAPP = {
  enabled: true,
  /** International format, e.g. 2557XXXXXXXX. */
  number: '255749288072',
  message: 'Hello MbunieTech, I would like to ask about your services.',
  label: 'WhatsApp',
};

export const APPEARANCE = { accentColor: '' };
