import type { LucideIcon } from '@lucide/angular';

/** Site-wide types shared across pages, data and UI components. */

export interface NavItem {
  label: string;
  path: string;
}

/** Brand marks are inlined (Lucide dropped brand icons). */
export type BrandIconName = 'github' | 'linkedin' | 'x' | 'instagram';

export interface SocialLink {
  label: string;
  url: string;
  brand: BrandIconName;
}

export interface ContactInfo {
  email: string;
  phone: string;
  location: string;
  hours: string;
}

export interface Stat {
  /** Animated target value. */
  value: number;
  /** Rendered after the number, e.g. "%", "+", "k". */
  suffix?: string;
  label: string;
  hint: string;
}

export interface ProcessStep {
  step: string;
  title: string;
  description: string;
  icon: LucideIcon;
}

export interface Value {
  title: string;
  description: string;
  icon: LucideIcon;
}

export interface Milestone {
  year: string;
  title: string;
  description: string;
}

/** Deterministic illustration variants — original SVG artwork, no stock imagery. */
export type VisualVariant =
  | 'dashboard'
  | 'mobile'
  | 'design'
  | 'cloud'
  | 'neural'
  | 'network';

export interface FooterColumn {
  title: string;
  links: NavItem[];
}
