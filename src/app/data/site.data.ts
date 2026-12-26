import {
  LucideCodeXml,
  LucideCompass,
  LucideEye,
  LucideFlaskConical,
  LucideGauge,
  LucideLayers,
  LucideLightbulb,
  LucidePalette,
  LucideRocket,
  LucideSearch,
  LucideShieldCheck,
  LucideHeartHandshake,
  LucideTarget,
  LucideWrench,
} from '@lucide/angular';
import type {
  ContactInfo,
  FooterColumn,
  Milestone,
  NavItem,
  ProcessStep,
  SocialLink,
  Stat,
  Value,
} from '../models/site.model';

/** Launch URL for unified MbunieEduHub SSO (clients and staff/admins). */
export const EDUHUB_SSO_URL = 'https://mbuniehub.com/sso/launch?target=mt';

export const BRAND = {
  name: 'MbunieTech',
  legalName: 'MbunieTech',
  tagline: 'Product engineering for ambitious teams',
  description:
    'A Tanzanian product engineering studio that designs, builds and manages web, mobile, cloud and data systems.',
  foundedYear: 2014,
  logo: '/images/logo-192.png',
};

export const NAV_ITEMS: NavItem[] = [
  { label: 'Home', path: '/' },
  { label: 'About', path: '/about' },
  { label: 'Services', path: '/services' },
  { label: 'Products', path: '/products' },
  { label: 'Projects', path: '/projects' },
  { label: 'Contact', path: '/contact' },
];

export const SOCIAL_LINKS: SocialLink[] = [
  { label: 'GitHub', url: 'https://github.com', brand: 'github' },
  { label: 'LinkedIn', url: 'https://linkedin.com', brand: 'linkedin' },
  { label: 'X', url: 'https://x.com', brand: 'x' },
  { label: 'Instagram', url: 'https://instagram.com', brand: 'instagram' },
];

export const CONTACT_INFO: ContactInfo = {
  email: 'hello@mbunietech.co.tz',
  phone: '+255 22 123 4567',
  location: 'Sam Nujoma Road, Dar es Salaam, Tanzania',
  hours: 'Monday to Friday · 08:00 to 17:00 EAT',
};

export const STATS: Stat[] = [
  { value: 148, suffix: '', label: 'Projects delivered', hint: 'Across Tanzania and East Africa since 2014' },
  { value: 40, suffix: '+', label: 'Technologies in use', hint: 'Chosen for fit, not hype' },
  { value: 98, suffix: '%', label: 'Client satisfaction', hint: 'Measured after every launch' },
  { value: 12, suffix: '+', label: 'Years of experience', hint: 'Founded in 2014' },
];

export const PROCESS_STEPS: ProcessStep[] = [
  {
    step: '01',
    title: 'Discovery',
    description:
      'We map your users, constraints and commercial goals, then agree on what success actually looks like.',
    icon: LucideSearch,
  },
  {
    step: '02',
    title: 'Planning',
    description:
      'Scope is cut into deliverable slices with a realistic roadmap, technical approach and risk register.',
    icon: LucideCompass,
  },
  {
    step: '03',
    title: 'Design',
    description:
      'Flows, wireframes and a reusable design system, validated with real users before a line of code.',
    icon: LucidePalette,
  },
  {
    step: '04',
    title: 'Development',
    description:
      'Short iterations, frequent delivery and code reviews. You see progress every week.',
    icon: LucideCodeXml,
  },
  {
    step: '05',
    title: 'Testing',
    description:
      'Automated unit, integration and full coverage, accessibility checks and performance budgets.',
    icon: LucideFlaskConical,
  },
  {
    step: '06',
    title: 'Deployment',
    description:
      'Releases with no downtime, observability dashboards and a handover your team can actually run.',
    icon: LucideRocket,
  },
];

export const WHY_US: Value[] = [
  {
    title: 'Practical innovation',
    description:
      'We adopt new technology when it removes cost or risk, never for the novelty. Every stack decision is defensible in a year.',
    icon: LucideLightbulb,
  },
  {
    title: 'Experienced development approach',
    description:
      'Senior engineers stay on your project from kickoff to handover. Reviews, tests and documentation are part of the definition of done.',
    icon: LucideShieldCheck,
  },
  {
    title: 'User focused design',
    description:
      'Research, prototypes and usability sessions shape the product before build, so we solve the right problem the first time.',
    icon: LucideEye,
  },
  {
    title: 'Scalable technologies',
    description:
      'Modular architecture, infrastructure as code and CI/CD pipelines that hold up when traffic grows tenfold.',
    icon: LucideLayers,
  },
];

export const CORE_VALUES: Value[] = [
  {
    title: 'Craft over shortcuts',
    description:
      'Clean architecture and considered interfaces age well. We refuse debt we would not accept in our own products.',
    icon: LucideWrench,
  },
  {
    title: 'Transparency by default',
    description:
      'Open budgets, open roadmaps, open demos. You always know what is being built, what it costs and why.',
    icon: LucideGauge,
  },
  {
    title: 'Ownership end to end',
    description:
      'We do not disappear at launch. We instrument, monitor and iterate until the numbers move.',
    icon: LucideTarget,
  },
  {
    title: 'Curiosity with intent',
    description:
      'Time is reserved each sprint for evaluating tools, patterns and workflows that make delivery faster.',
    icon: LucideHeartHandshake,
  },
];

export const APPROACH: { title: string; description: string }[] = [
  {
    title: 'Start with the problem, not the stack',
    description:
      'Technology choices come last. We spend the first days understanding users, constraints and the economics behind the request.',
  },
  {
    title: 'Ship in small, reversible slices',
    description:
      'Every increment is deployable. Feedback arrives while changes are still cheap to make.',
  },
  {
    title: 'Design systems, not screens',
    description:
      'Tokens, components and documented patterns keep a product consistent as teams and platforms grow.',
  },
  {
    title: 'Automate the boring parts',
    description:
      'Testing, provisioning, releases and reporting are pipelines, so engineers spend time on the product.',
  },
  {
    title: 'Measure what matters',
    description:
      'Performance budgets, product analytics and error budgets turn opinions into decisions.',
  },
];

export const STORY_MILESTONES: Milestone[] = [
  {
    year: '2014',
    title: 'Three engineers, one promise',
    description:
      'MbunieTech started in a small office in Dar es Salaam with a simple rule: only ship work we would put our own name on.',
  },
  {
    year: '2017',
    title: 'First enterprise platform',
    description:
      'We delivered a shared operations platform for a logistics client that still runs, and scales, today.',
  },
  {
    year: '2020',
    title: 'Cloud practice opens',
    description:
      'Remote delivery and a dedicated cloud team brought infrastructure as code into every engagement.',
  },
  {
    year: '2023',
    title: 'Data & analytics practice',
    description:
      'A focused team began shipping reporting, document automation and analytics products for regulated clients.',
  },
  {
    year: '2026',
    title: 'Where we are now',
    description:
      '42 people across product design, engineering and platform, building for businesses across Tanzania and East Africa.',
  },
];

export const CLIENT_LOGOS: string[] = [
  'Aureon',
  'Fintrail',
  'Northwind',
  'Vectra Health',
  'Meridian Bank',
  'Orbital Logistics',
];

export const FOOTER_COLUMNS: FooterColumn[] = [
  {
    title: 'Company',
    links: NAV_ITEMS,
  },
  {
    title: 'Resources',
    links: [
      { label: 'Case studies', path: '/projects' },
      { label: 'Our process', path: '/#process' },
      { label: 'Why MbunieTech', path: '/about' },
      { label: 'Open roles', path: '/contact' },
    ],
  },
];

export const PAGE_TITLES: Record<string, string> = {
  home: 'MbunieTech | Product Engineering, Cloud & Data Studio, Tanzania',
  about: 'About MbunieTech | Story, values and team',
  services: 'Services | Web, Mobile, Cloud, Data & Consultancy | MbunieTech',
  products: 'Products | MbunieTech',
  projects: 'Projects | Selected work | MbunieTech',
  contact: 'Contact MbunieTech | Start a project',
};
