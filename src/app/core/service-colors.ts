/**
 * One identity per service, built only from the colours already used on the home
 * page: cyan, the navy steps and white. `accent` marks the service on dark
 * surfaces (home cards, jump-bar dot, band edge); `bg` / `fg` are the section's
 * background and its text colour (all pairs are above 4.5:1 contrast).
 */
export interface ServiceColor {
  accent: string;
  bg: string;
  fg: string;
}

const COLORS: ServiceColor[] = [
  { accent: '#00deff', bg: '#00deff', fg: '#021d44' }, // cyan band
  { accent: '#4de6ff', bg: '#021d44', fg: '#ffffff' }, // deepest navy
  { accent: '#c2f7ff', bg: '#ffffff', fg: '#021d44' }, // white
  { accent: '#8aeeff', bg: '#063a78', fg: '#ffffff' }, // hero navy
  { accent: '#2a78c0', bg: '#f4f8fc', fg: '#021d44' }, // pale blue-grey
  { accent: '#ffffff', bg: '#0a4a92', fg: '#ffffff' }, // stats blue
];

export function serviceColor(index: number): ServiceColor {
  return COLORS[((index % COLORS.length) + COLORS.length) % COLORS.length];
}

/** Inline custom properties consumed by the `.nx-svc` styles. */
export function serviceStyle(index: number): Record<string, string> {
  const c = serviceColor(index);
  return { '--svc': c.accent, '--svc-bg': c.bg, '--svc-fg': c.fg };
}
