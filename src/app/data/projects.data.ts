import type { Project, ProjectCategory } from '../models/project.model';

export const PROJECT_CATEGORIES: (ProjectCategory | 'All')[] = [
  'All',
  'Web',
  'Mobile',
  'Cloud',
  'AI',
  'Design',
];

export const PROJECTS: Project[] = [
  {
    slug: 'helio-analytics-platform',
    title: 'Helio Analytics Platform',
    client: 'Aureon',
    category: 'Web',
    year: 2025,
    summary: 'A live analytics workspace used by 12,000 operators daily.',
    challenge:
      'Aureon’s reporting lived in 40+ spreadsheets and a nightly batch job. Analysts waited until morning to see yesterday’s numbers, and every new metric required a developer.',
    solution:
      'We built a streaming ingestion pipeline and a configurable workspace on Angular with a typed query layer. Drag and drop widgets, saved views and row level permissions let analysts answer their own questions while governance stayed intact.',
    outcomes: [
      { value: '12k', label: 'Daily operators' },
      { value: '8s', label: 'Report time, down from 6h' },
      { value: '63%', label: 'Fewer unplanned data requests' },
    ],
    technologies: ['Angular', 'TypeScript', 'ClickHouse', 'Kafka', 'Node.js', 'GraphQL'],
    services: ['Web Application Development', 'UI/UX Design'],
    featured: true,
    visual: 'dashboard',
    accent: 'brand',
  },
  {
    slug: 'fieldnote-mobile-app',
    title: 'Fieldnote',
    client: 'Vectra Health',
    category: 'Mobile',
    year: 2025,
    summary: 'Offline ready clinical notes app for home care nurses.',
    challenge:
      'Nurses documented visits on paper because the existing app lost data whenever connectivity dropped in rural homes. Records had to be entered again at the end of every shift.',
    solution:
      'Fieldnote writes locally first and syncs when the network returns, with conflict resolution designed around clinical priority. Biometric sign in, templated notes and a two tap flow cut documentation to under three minutes per visit.',
    outcomes: [
      { value: '3 min', label: 'Average visit note' },
      { value: '99.98%', label: 'Sync success rate' },
      { value: '4.8', label: 'App store rating' },
    ],
    technologies: ['Ionic', 'Angular', 'Capacitor', 'SQLite', 'PostgreSQL', 'Fastlane'],
    services: ['Mobile Application Development', 'UI/UX Design'],
    featured: true,
    visual: 'mobile',
    accent: 'iris',
  },
  {
    slug: 'fintrail-fraud-detection',
    title: 'Fintrail Fraud Radar',
    client: 'Fintrail',
    category: 'AI',
    year: 2024,
    summary: 'A fraud detection service that reviews transactions in real time.',
    challenge:
      'Manual screening rules produced a 91% false positive rate. Analysts burned hours each day clearing legitimate payments while genuine fraud slipped through in new patterns.',
    solution:
      'We shipped a gradient boosted model behind an evaluation harness, with a human review queue for borderline cases and full feature attribution for auditors. Models retrain weekly against confirmed outcomes.',
    outcomes: [
      { value: '-71%', label: 'False positives' },
      { value: '40ms', label: 'p95 scoring latency' },
      { value: '3.4×', label: 'Analyst throughput' },
    ],
    technologies: ['Python', 'PyTorch', 'FastAPI', 'MLflow', 'pgvector', 'AWS'],
    services: ['Artificial Intelligence', 'Cloud Solutions'],
    featured: true,
    visual: 'neural',
    accent: 'brand',
  },
  {
    slug: 'orbital-fleet-cloud',
    title: 'Orbital Fleet Migration',
    client: 'Orbital Logistics',
    category: 'Cloud',
    year: 2024,
    summary: 'Migration of a 14 year old monolith to Kubernetes with no downtime.',
    challenge:
      'A freight tracking monolith ran on ageing hardware with weekly maintenance windows. Releases took a full day and scaled badly during seasonal peaks.',
    solution:
      'We progressively migrated the platform into domain services, containerised each with Terraform managed infrastructure and moved traffic progressively behind feature flags. Rollbacks became a single command.',
    outcomes: [
      { value: '0 min', label: 'Downtime during cutover' },
      { value: '-46%', label: 'Infrastructure cost' },
      { value: '18×', label: 'Release frequency' },
    ],
    technologies: ['Kubernetes', 'Terraform', 'AWS', 'Docker', 'GitHub Actions', 'Datadog'],
    services: ['Cloud Solutions', 'IT Consultancy & Managed Support'],
    featured: true,
    visual: 'cloud',
    accent: 'iris',
  },
  {
    slug: 'meridian-mobile-banking',
    title: 'Meridian Mobile Banking',
    client: 'Meridian Bank',
    category: 'Mobile',
    year: 2024,
    summary: 'A rebuilt retail banking app with biometric onboarding.',
    challenge:
      'Onboarding abandoned at 62% and the legacy app took eleven seconds to open. Support tickets were dominated by failed identity checks.',
    solution:
      'We redesigned onboarding into six short steps with progressive document capture, shipped a cold start budget of 1.2 seconds and added biometric extra verification for sensitive actions.',
    outcomes: [
      { value: '+38%', label: 'Onboarding completion' },
      { value: '1.2s', label: 'Cold start' },
      { value: '-52%', label: 'Identity check tickets' },
    ],
    technologies: ['Ionic', 'Capacitor', 'Swift', 'Kotlin', 'Node.js'],
    services: ['Mobile Application Development', 'UI/UX Design'],
    featured: false,
    visual: 'mobile',
    accent: 'brand',
  },
  {
    slug: 'northwind-commerce',
    title: 'Northwind Commerce',
    client: 'Northwind',
    category: 'Web',
    year: 2023,
    summary: 'Headless storefront with editorial merchandising tools.',
    challenge:
      'Merchandising teams waited on developers for every homepage change, and page speed suffered under a heavy third party tag load.',
    solution:
      'A headless storefront with server rendering, an editorial CMS for campaigns and a strict tag budget. Editors publish without deploys; performance is enforced in CI.',
    outcomes: [
      { value: '+24%', label: 'Conversion rate' },
      { value: '96', label: 'Lighthouse performance' },
      { value: '0', label: 'Developer deploys per campaign' },
    ],
    technologies: ['Angular', 'Node.js', 'GraphQL', 'Contentful', 'Vercel', 'Playwright'],
    services: ['Web Application Development', 'UI/UX Design'],
    featured: false,
    visual: 'dashboard',
    accent: 'iris',
  },
  {
    slug: 'aperture-design-system',
    title: 'Aperture Design System',
    client: 'Internal product group',
    category: 'Design',
    year: 2023,
    summary: 'A token based system unifying four products and two brands.',
    challenge:
      'Four product teams maintained separate component libraries. A button change took weeks to propagate and accessibility fixes were applied inconsistently.',
    solution:
      'We consolidated to a single token pipeline feeding Figma and code, rebuilt the shared components with tests, and documented usage rules including dark mode and reduced motion.',
    outcomes: [
      { value: '4→1', label: 'Component libraries' },
      { value: '-62%', label: 'UI defect rate' },
      { value: 'AA', label: 'WCAG conformance' },
    ],
    technologies: ['Figma', 'Storybook', 'Angular', 'Design Tokens', 'Chromatic'],
    services: ['UI/UX Design', 'Web Application Development'],
    featured: false,
    visual: 'design',
    accent: 'iris',
  },
  {
    slug: 'vectra-care-portal',
    title: 'Vectra Care Portal',
    client: 'Vectra Health',
    category: 'Design',
    year: 2023,
    summary: 'Patient portal redesign researched with 40+ patients.',
    challenge:
      'Patients could not find results or book appointments without calling support, and the existing interface failed basic contrast checks.',
    solution:
      'We ran contextual research with patients and carers, redesigned the information architecture around three core tasks and validated the flows with moderated testing before build.',
    outcomes: [
      { value: '-44%', label: 'Support calls' },
      { value: '92%', label: 'Task success rate' },
      { value: '4.7/5', label: 'Satisfaction score' },
    ],
    technologies: ['Figma', 'Maze', 'Accessibility audit', 'Angular'],
    services: ['UI/UX Design'],
    featured: false,
    visual: 'design',
    accent: 'brand',
  },
  {
    slug: 'atlas-demand-forecasting',
    title: 'Atlas Demand Forecasting',
    client: 'Northwind',
    category: 'AI',
    year: 2022,
    summary: 'Demand forecasting that cut stock shortages across 300 stores.',
    challenge:
      'Buyers relied on spreadsheets and intuition. Stock shortages cost revenue in peak weeks while slow movers tied up working capital the rest of the year.',
    solution:
      'A hierarchical forecasting service blending sales history, promotions and local events, with scenario planning in the buying tool and confidence bands buyers actually trust.',
    outcomes: [
      { value: '-27%', label: 'Stock shortage events' },
      { value: '19%', label: 'Lower excess inventory' },
      { value: '300', label: 'Stores covered' },
    ],
    technologies: ['Python', 'PyTorch', 'Airflow', 'FastAPI', 'PostgreSQL', 'Azure'],
    services: ['Artificial Intelligence', 'IT Consultancy & Managed Support'],
    featured: false,
    visual: 'network',
    accent: 'iris',
  },
];

export const FEATURED_PROJECTS: Project[] = PROJECTS.filter((project) => project.featured);

export function findProjectBySlug(slug: string): Project | undefined {
  return PROJECTS.find((project) => project.slug === slug);
}
