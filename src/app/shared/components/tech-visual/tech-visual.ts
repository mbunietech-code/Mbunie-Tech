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
  grid: string;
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
  bg: '#0a101f',
  bg2: '#0d1424',
  panel: 'rgba(255,255,255,0.045)',
  panel2: 'rgba(255,255,255,0.065)',
  stroke: 'rgba(255,255,255,0.14)',
  muted: '#94a1b8',
  grid: 'rgba(255,255,255,0.05)',
  accent: '#2f6bff',
  accent2: '#5a86ff',
  accentDeep: '#7c5cff',
};

const LIGHT: Palette = {
  bg: '#f7f9fc',
  bg2: '#eef2f8',
  panel: '#ffffff',
  panel2: '#ffffff',
  stroke: 'rgba(7,11,22,0.12)',
  muted: '#94a1b8',
  grid: 'rgba(7,11,22,0.06)',
  accent: '#2f6bff',
  accent2: '#5a86ff',
  accentDeep: '#7c5cff',
};

const IRIS_DARK: Partial<Palette> = { accent: '#7c5cff', accent2: '#a78bfa', accentDeep: '#5a86ff' };
const IRIS_LIGHT: Partial<Palette> = { accent: '#6242e6', accent2: '#7c5cff', accentDeep: '#2f6bff' };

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
    return { accent: `nx-a-${key}`, fade: `nx-f-${key}`, grid: `nx-g-${key}` };
  });

  /** Neural-network node layers. */
  protected readonly neural = computed(() => {
    const inputs: Point[] = [90, 150, 210, 270].map((y) => ({ x: 88, y }));
    const hidden: Point[] = [70, 130, 190, 250, 310].map((y) => ({ x: 236, y }));
    const outputs: Point[] = [150, 240].map((y) => ({ x: 386, y }));
    const links: Link[] = [
      ...inputs.flatMap((a) => hidden.map((b) => ({ x1: a.x, y1: a.y, x2: b.x, y2: b.y }))),
      ...hidden.flatMap((a) => outputs.map((b) => ({ x1: a.x, y1: a.y, x2: b.x, y2: b.y }))),
    ];
    return { inputs, hidden, outputs, links };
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
