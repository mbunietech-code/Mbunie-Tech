import type { TeamMember } from '../models/team.model';

export const TEAM: TeamMember[] = [
  {
    name: 'Atanas',
    role: 'Founder & CEO',
    bio: 'Founded APKnation in Dar es Salaam after a decade leading delivery teams. Keeps the roadmap honest.',
    initials: 'AT',
    expertise: ['Product strategy', 'Delivery', 'Client partnerships'],
  },
  {
    name: 'Mussa',
    role: 'Founder & CTO',
    bio: 'Systems engineer at heart. Believes most performance problems are architecture problems.',
    initials: 'MU',
    expertise: ['Architecture', 'Cloud', 'TypeScript'],
  },
  {
    name: 'Amiri',
    role: 'Head of Design',
    bio: 'Design systems obsessive. Runs the research sessions that stop us building the wrong thing.',
    initials: 'AM',
    expertise: ['UX research', 'Design systems', 'Accessibility'],
  },
  {
    name: 'Sophia',
    role: 'Head of Data',
    bio: 'Builds data platforms with tests and documentation. Previously reporting systems for retail at scale.',
    initials: 'SO',
    expertise: ['Data platforms', 'Analytics', 'Python'],
  },
];
