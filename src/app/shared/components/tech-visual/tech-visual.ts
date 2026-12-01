import { ChangeDetectionStrategy, Component, computed, input } from '@angular/core';
import type { VisualVariant } from '../../../models/site.model';

type Tone = 'dark' | 'light';
type Accent = 'brand' | 'iris';

interface Palette {
  bg: string;
  bg2: string;
  panel: string;
  panel2: string;
  stroke: string;
  muted: string;
  accent: string;
  accent2: string;
  accentDeep: string;
}

/**
 * SVG palettes mirror the design tokens in styles.css exactly:
 * ink-850/800, mist-50/100/400, brand-500/400 and iris-600/500/400.
 * They are inlined here because SVG attributes cannot read CSS variables
 * reliably in every browser.
 */
const DARK: Palette = {
  bg: '#043068',
  bg2: '#063a78',
  panel: 'rgba(255,255,255,0.045)',
  panel2: 'rgba(255,255,255,0.065)',
  stroke: 'rgba(255,255,255,0.14)',
  muted: '#8ea6c2',
  accent: '#00deff',
  accent2: '#4de6ff',
  accentDeep: '#00deff',
};

const LIGHT: Palette = {
  bg: '#f4f8fc',
  bg2: '#e8f0f8',
  panel: '#ffffff',
  panel2: '#ffffff',
  stroke: 'rgba(2,29,68,0.14)',
  muted: '#8ea6c2',
  accent: '#00b4d2',
  accent2: '#00deff',
  accentDeep: '#00809a',
};

const IRIS_DARK: Partial<Palette> = { accent: '#8aeeff', accent2: '#c2f7ff', accentDeep: '#4de6ff' };
const IRIS_LIGHT: Partial<Palette> = { accent: '#1260ad', accent2: '#2a78c0', accentDeep: '#00809a' };

interface Point {
  x: number;
  y: number;
}

interface Link {
  x1: number;
  y1: number;
  x2: number;
  y2: number;
}

/**
 * Original, deterministic SVG artwork used everywhere an image would
 * normally sit, service illustrations and project covers. No stock
 * photography, so nothing can 404 and the palette always matches.
 */
@Component({
  selector: 'nx-tech-visual',
  changeDetection: ChangeDetectionStrategy.OnPush,
  host: { class: 'nx-tech-visual' },
  templateUrl: './tech-visual.html',
})
export class NxTechVisual {
  readonly variant = input.required<VisualVariant>();
  readonly tone = input<Tone>('dark');
  readonly accent = input<Accent>('brand');

  protected readonly c = computed<Palette>(() => {
    const base = this.tone() === 'dark' ? DARK : LIGHT;
    const override = this.accent() === 'iris' ? (this.tone() === 'dark' ? IRIS_DARK : IRIS_LIGHT) : {};
    return { ...base, ...override };
  });

  protected readonly ids = computed(() => {
    const key = `${this.variant()}-${this.tone()}-${this.accent()}`;
    return { accent: `nx-a-${key}`, fade: `nx-f-${key}` };
  });

  /** Consultancy network: hub, satellites and a rotating orbit. */
  protected readonly network = computed(() => {
    const hub: Point = { x: 240, y: 170 };
    const satellites: Point[] = Array.from({ length: 6 }, (_, index) => {
      const angle = (Math.PI * 2 * index) / 6 - Math.PI / 2;
      return { x: hub.x + Math.cos(angle) * 118, y: hub.y + Math.sin(angle) * 118 };
    });
    const links: Link[] = satellites.map((satellite) => ({
      x1: hub.x,
      y1: hub.y,
      x2: satellite.x,
      y2: satellite.y,
    }));
    return { hub, satellites, links };
  });
}
