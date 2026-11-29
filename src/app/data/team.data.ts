import type { TeamMember } from '../models/team.model';

export const TEAM: TeamMember[] = [
  {
    name: 'Amara Okafor',
    role: 'Co-founder & CEO',
    bio: 'Former platform lead at a payments company. Keeps the roadmap honest and the coffee strong.',
    initials: 'AO',
    expertise: ['Product strategy', 'Delivery', 'Client partnerships'],
  },
  {
    name: 'Tomás Herrera',
    role: 'Co-founder & CTO',
    bio: 'Twenty years in distributed systems. Believes most performance problems are architecture problems.',
    initials: 'TH',
    expertise: ['System architecture', 'Cloud', 'Go & TypeScript'],
  },
  {
    name: 'Ines Kowalski',
    role: 'Head of Design',
    bio: 'Design systems obsessive. Runs the research sessions that stop us building the wrong thing.',
    initials: 'IK',
    expertise: ['UX research', 'Design systems', 'Accessibility'],
  },
  {
    name: 'Jonah Weiss',
    role: 'Lead Frontend Engineer',
    bio: 'Angular contributor and accessibility advocate. Obsessed with render budgets and input delay.',
    initials: 'JW',
    expertise: ['Angular', 'Performance', 'Frontend architecture'],
  },
  {
    name: 'Sofia Almeida',
    role: 'Head of Data',
    bio: 'Builds data platforms with tests and documentation. Previously reporting systems for retail at scale.',
    initials: 'SA',
    expertise: ['Data platforms', 'Analytics', 'Python'],
  },
  {
    name: 'Kwame Boateng',
    role: 'Head of Cloud',
    bio: 'Turns fragile infrastructure into code you can read. Terraform reviewer by temperament.',
    initials: 'KB',
    expertise: ['AWS', 'Kubernetes', 'Terraform'],
  },
];
