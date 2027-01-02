/**
 * Industries, blog and cost estimator: built-in defaults. The admin system
 * overrides them at runtime (see core/content/load-site-content.ts).
 */
export interface Industry { title: string; slug: string; icon: string; summary: string; challenges: string[]; solutions: string[]; }
export interface Post { title: string; slug: string; published: boolean; date: string; summary: string; body: string; image: string; }
export interface EstimateOption { label: string; price: number; }

export const INDUSTRIES_PAGE = {
  title: 'Industries we build for',
  description: 'Every sector works differently. These are the problems we can help you solve.',
};

export const INDUSTRIES: Industry[] = [
  {
    title: 'Education', slug: 'education', icon: 'lightbulb',
    summary: 'Systems for schools, colleges and training providers.',
    challenges: ['Admissions and records kept on paper', 'Fee balances that are hard to follow', 'Slow communication with parents'],
    solutions: ['Student records and admissions', 'Fee collection and statements', 'Results and notices by web, SMS or app'],
  },
  {
    title: 'Health', slug: 'health', icon: 'heart',
    summary: 'Tools for clinics, pharmacies and care providers.',
    challenges: ['Patient history spread across files', 'Long queues at reception', 'Stock that runs out without warning'],
    solutions: ['Patient records with controlled access', 'Appointments and reminders', 'Pharmacy stock and expiry alerts'],
  },
  {
    title: 'Retail and trade', slug: 'retail', icon: 'boxes',
    summary: 'Sales and stock systems for shops and distributors.',
    challenges: ['Stock figures that do not match the shelf', 'No clear view of profit per branch', 'Orders taken by phone and lost'],
    solutions: ['Point of sale and inventory', 'Branch reports and dashboards', 'Online ordering and delivery tracking'],
  },
  {
    title: 'Finance', slug: 'finance', icon: 'shield',
    summary: 'Secure systems for savings groups, lenders and finance teams.',
    challenges: ['Manual loan and repayment tracking', 'Reports that take days', 'Weak audit trails'],
    solutions: ['Member, loan and repayment management', 'Scheduled reports', 'Role-based access and audit logs'],
  },
];

export const BLOG_PAGE = { title: 'Insights', description: 'Notes from our team on building software in East Africa.' };
export const POSTS: Post[] = [];

export const ESTIMATOR = {
  title: 'Estimate your project',
  description: 'Choose what you need and send it to us.',
  currency: 'TZS',
  note: 'This is an early estimate, not a quotation. The final price follows a short discovery call.',
  /** A price of 0 means "not set": no figure is shown until the admin enters prices. */
  types: [
    { label: 'Website', price: 0 }, { label: 'Web system', price: 0 }, { label: 'Mobile app', price: 0 },
  ] as EstimateOption[],
  features: [
    { label: 'User accounts and sign-in', price: 0 }, { label: 'Online payments', price: 0 },
    { label: 'Admin dashboard', price: 0 }, { label: 'SMS or email notifications', price: 0 },
    { label: 'Reports and charts', price: 0 }, { label: 'Kiswahili and English', price: 0 },
  ] as EstimateOption[],
};
