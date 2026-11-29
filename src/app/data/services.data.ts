import { LucideBrainCircuit, LucideCloud, LucideCodeXml, LucideCompass, LucidePalette, LucideSmartphone } from '@lucide/angular';
import type { Service } from '../models/service.model';

export const SERVICES: Service[] = [
  {
    slug: 'web-application-development',
    title: 'Web Application Development',
    summary:
      'Fast, accessible web products built on modern front-end and API architectures.',
    description:
      'From marketing platforms to complex multi-tenant products, we build web applications that stay fast under load and easy to extend. Every engagement ships with a component library, automated tests and a CI pipeline your team can take over without a rewrite.',
    icon: LucideCodeXml,
    visual: 'dashboard',
    benefits: [
      'Sub-second page loads with Core Web Vitals held to a budget',
      'Accessible interfaces that meet WCAG 2.2 AA by default',
      'Design system shared between product, marketing and mobile',
      'Automated release pipeline with preview environments per branch',
    ],
    technologies: ['Angular', 'TypeScript', 'Node.js', 'NestJS', 'PostgreSQL', 'GraphQL', 'Playwright'],
    deliverables: ['Application shell & architecture', 'Component library', 'Test suite', 'CI/CD pipeline'],
  },
  {
    slug: 'mobile-application-development',
    title: 'Mobile Application Development',
    summary:
      'Native-quality iOS and Android apps with one codebase and platform-aware detail.',
    description:
      'We ship mobile products that feel native on both platforms — offline-first data, biometric auth, push flows and app-store release management included. Shared logic keeps cost predictable while platform-specific UI keeps the experience honest.',
    icon: LucideSmartphone,
    visual: 'mobile',
    benefits: [
      'Single codebase with platform-specific interaction patterns',
      'Offline-first sync for field and travel use cases',
      'Crash-free sessions tracked from day one',
      'Store submission and phased rollout handled for you',
    ],
    technologies: ['Ionic', 'Angular', 'Capacitor', 'Swift', 'Kotlin', 'Firebase', 'Fastlane'],
    deliverables: ['Cross-platform app', 'Design kit for iOS & Android', 'Analytics schema', 'Store listing assets'],
  },
  {
    slug: 'ui-ux-design',
    title: 'UI/UX Design',
    summary:
      'Research-led interfaces and design systems that make complex products feel simple.',
    description:
      'We start with the jobs your users are trying to finish, then design flows that remove friction instead of adding features. Output is a production-ready system — tokens, components and usage rules — so engineering never guesses at spacing, states or colour.',
    icon: LucidePalette,
    visual: 'design',
    benefits: [
      'User research and usability testing before visual design',
      'Design tokens that sync straight into the codebase',
      'Documented states, empty states and error handling',
      'Prototypes that validate riskiest flows first',
    ],
    technologies: ['Figma', 'Design Tokens', 'Storybook', 'Maze', 'WCAG 2.2', 'Framer'],
    deliverables: ['Research report', 'Hi-fi prototypes', 'Design system', 'Usability test results'],
  },
  {
    slug: 'cloud-solutions',
    title: 'Cloud Solutions',
    summary:
      'Secure, cost-aware infrastructure that scales with demand instead of with headcount.',
    description:
      'We design and operate cloud platforms with infrastructure as code, sensible guard rails and real observability. Whether you are migrating a legacy system or starting greenfield, you get environments that are reproducible, auditable and cheap to run.',
    icon: LucideCloud,
    visual: 'cloud',
    benefits: [
      'Reproducible environments defined entirely as code',
      'Autoscaling and cost dashboards with alert thresholds',
      'Least-privilege access, secrets management and audit trails',
      '99.9% availability targets backed by SLOs',
    ],
    technologies: ['AWS', 'Azure', 'Kubernetes', 'Terraform', 'Docker', 'GitHub Actions', 'Datadog'],
    deliverables: ['Reference architecture', 'IaC modules', 'Observability stack', 'Runbook & hand-over'],
  },
  {
    slug: 'artificial-intelligence',
    title: 'Artificial Intelligence',
    summary:
      'Applied AI that removes real work — retrieval, forecasting and document automation.',
    description:
      'We build AI features with a measurable job to do: qualify leads, extract documents, forecast demand, answer support questions. Evaluation sets and human-in-the-loop review come as standard, so quality is a number rather than an opinion.',
    icon: LucideBrainCircuit,
    visual: 'neural',
    benefits: [
      'Evaluation harness with a baseline before any model change',
      'Retrieval pipelines with citation and permission controls',
      'Human-in-the-loop review for high-stakes decisions',
      'Cost and latency monitored per request',
    ],
    technologies: ['Python', 'PyTorch', 'LangChain', 'pgvector', 'OpenAI API', 'MLflow', 'FastAPI'],
    deliverables: ['Prototype & eval set', 'Inference API', 'Monitoring dashboard', 'Model card documentation'],
  },
  {
    slug: 'it-consultancy',
    title: 'IT Consultancy & Managed Support',
    summary:
      'Technical leadership and hands-on management of your whole technology estate.',
    description:
      'We look after the systems your business depends on. That means architecture audits and roadmaps, but also monitoring, security, incident response and day-to-day support — one accountable team for all of your technology.',
    icon: LucideCompass,
    visual: 'network',
    benefits: [
      'Independent audit of architecture, code and delivery flow',
      'Prioritised modernisation roadmap with cost estimates',
      'Fractional CTO and technical due diligence',
      'Managed monitoring, incident response and vendor coordination',
      'Team enablement: reviews, pairing and documentation',
    ],
    technologies: [
      'Architecture review',
      'Threat modelling',
      'FinOps',
      'Monitoring & SLOs',
      'Jira & Linear',
    ],
    deliverables: ['Audit report', 'Risk register', '12-month roadmap', 'Support runbook'],
  },
];
