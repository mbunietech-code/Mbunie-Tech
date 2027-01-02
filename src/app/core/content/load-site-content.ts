/**
 * Loads the content managed in the admin system and lays it over the built-in
 * defaults. It runs before the application starts, so every page simply reads
 * the data modules. If the system cannot be reached, the last copy this browser
 * received is used, and failing that the defaults: the site never goes blank.
 */
import { PRODUCTS } from '../../data/products.data';
import { SERVICES } from '../../data/services.data';
import * as growth from '../../data/growth.data';
import * as page from '../../data/page-content.data';
import * as site from '../../data/site.data';
import { TEAM } from '../../data/team.data';
import { TESTIMONIALS } from '../../data/testimonials.data';
import { iconByName } from '../icons';

const URL = '/api/site';
const CACHE_KEY = 'site-content-v1';
const TIMEOUT_MS = 3000;

type Dict = Record<string, unknown>;

const isObject = (value: unknown): value is Dict =>
  typeof value === 'object' && value !== null && !Array.isArray(value);

/** Overwrites `target` in place. Lists are replaced whole; objects merge. */
function overlay(target: object, source: unknown): void {
  if (!isObject(source)) return;
  const out = target as Dict;
  for (const [key, value] of Object.entries(source)) {
    const current = out[key];
    if (Array.isArray(current)) {
      if (Array.isArray(value)) current.splice(0, current.length, ...value);
    } else if (isObject(current)) {
      overlay(current, value);
    } else if (key in out && typeof value === typeof current) {
      out[key] = value;
    }
  }
}

function replaceList<T>(target: T[], section: unknown, map: (item: Dict) => T = (item) => item as T): void {
  const items = isObject(section) ? section['items'] : undefined;
  if (Array.isArray(items)) target.splice(0, target.length, ...items.map((item) => map(item as Dict)));
}

const withIcon = <T>(item: Dict): T => ({ ...item, icon: iconByName(String(item['icon'] ?? '')) }) as T;

/** Replaces wording that older saved content still carries. */
function reword(value: unknown): void {
  if (!value || typeof value !== 'object') return;
  const record = value as Record<string, unknown>;
  for (const [key, item] of Object.entries(record)) {
    if (item === 'Get in touch') record[key] = 'Contact us';
    else reword(item);
  }
}

export function applySiteContent(data: Dict): void {
  reword(data);
  overlay(site.BRAND, data['brand']);
  overlay(site.PAGE_TITLES, data['seo']);

  const navigation = data['navigation'];
  if (isObject(navigation)) {
    replaceList(site.NAV_ITEMS, navigation);
    overlay(page.NAV_ACTIONS, { ctaLabel: navigation['ctaLabel'], mobileCtaLabel: navigation['mobileCtaLabel'] });
  }

  const contact = data['contact_info'];
  if (isObject(contact)) {
    overlay(site.CONTACT_INFO, contact);
    replaceList(site.SOCIAL_LINKS, { items: contact['socials'] });
    // Content saved before we had our own page pointed at Instagram's home page.
    for (const link of site.SOCIAL_LINKS) {
      if (link.brand === 'instagram' && /^https?:\/\/(www\.)?instagram\.com\/?$/i.test(link.url)) {
        link.url = 'https://www.instagram.com/mbunietech/';
      }
    }
  }

  const footer = data['footer'];
  if (isObject(footer)) {
    overlay(page.FOOTER_TEXT, footer);
    if (Array.isArray(footer['columns'])) {
      site.FOOTER_COLUMNS.splice(0, site.FOOTER_COLUMNS.length, ...(footer['columns'] as typeof site.FOOTER_COLUMNS));
    }
  }

  overlay(page.APPEARANCE, data['appearance']);
  overlay(page.WHATSAPP, data['whatsapp']);
  overlay(page.HOME, data['home']);
  overlay(page.ABOUT, data['about']);
  overlay(page.SERVICES_PAGE, data['services_page']);
  overlay(page.PRODUCTS_PAGE, data['products_page']);
  overlay(page.CONTACT_PAGE, data['contact_page']);
  overlay(page.IDEAS_PAGE, data['ideas']);
  overlay(page.NOT_FOUND, data['not_found']);

  // Keep the top navigation in sync with the Ideas switch in the admin.
  const syncNav = (path: string, label: string, enabled: boolean): void => {
    const index = site.NAV_ITEMS.findIndex((item) => item.path === path);
    if (!enabled) {
      if (index !== -1) site.NAV_ITEMS.splice(index, 1);
      return;
    }
    if (index !== -1) return;
    const contactIndex = site.NAV_ITEMS.findIndex((item) => item.path === '/contact');
    site.NAV_ITEMS.splice(contactIndex === -1 ? site.NAV_ITEMS.length : contactIndex, 0, { label, path });
  };
  syncNav('/ideas', 'Ideas', page.IDEAS_PAGE.enabled);

  const clients = data['clients'];
  if (isObject(clients) && Array.isArray(clients['items'])) {
    site.CLIENT_LOGOS.splice(0, site.CLIENT_LOGOS.length, ...(clients['items'] as string[]));
  }

  replaceList(site.WHY_US, data['why_us'], withIcon);
  replaceList(site.PROCESS_STEPS, data['process_steps'], withIcon);
  replaceList(site.CORE_VALUES, data['core_values'], withIcon);
  replaceList(SERVICES, data['services'], withIcon);
  replaceList(site.STATS, data['stats']);
  replaceList(site.STORY_MILESTONES, data['milestones']);
  replaceList(site.APPROACH, data['approach']);
  replaceList(TEAM, data['team']);
  replaceList(TESTIMONIALS, data['testimonials']);
  replaceList(PRODUCTS, data['products']);
  overlay(growth.INDUSTRIES_PAGE, data['industries']);
  replaceList(growth.INDUSTRIES, data['industries']);
  overlay(growth.BLOG_PAGE, data['blog']);
  replaceList(growth.POSTS, data['blog']);
  overlay(growth.ESTIMATOR, data['estimator']);
  retireRemovedLinks();
  addGrowthLinks();
}

/** Footer links for the newer pages, also when the footer was published before they existed. */
export function addGrowthLinks(): void {
  const column = site.FOOTER_COLUMNS.at(-1);
  if (!column) return;
  const has = (path: string): boolean => site.FOOTER_COLUMNS.some((c) => c.links.some((l) => l.path === path));
  const links = [
    { label: 'Industries', path: '/industries' },
    { label: 'Project estimate', path: '/estimate' },
    ...(growth.POSTS.some((p) => p.published) ? [{ label: 'Insights', path: '/blog' }] : []),
  ];
  column.links.push(...links.filter((l) => !has(l.path)));
}

/** Published content may still link to pages that have since been removed. */
function retireRemovedLinks(): void {
  const isOld = (path: string): boolean => /^\/(projects|careers)(\/|$)/.test(path);
  const keep = <T extends { path: string }>(links: T[]): T[] => links.filter((link) => !isOld(link.path));

  site.NAV_ITEMS.splice(0, site.NAV_ITEMS.length, ...keep(site.NAV_ITEMS));
  for (const column of site.FOOTER_COLUMNS) {
    column.links.splice(0, column.links.length, ...keep(column.links).filter((link) => link.label !== 'Open roles'));
  }
  if (isOld(page.HOME.hero.secondaryLink)) page.HOME.hero.secondaryLink = '/products';
  if (page.HOME.featured.linkLabel === 'All projects') page.HOME.featured.linkLabel = 'All products';
}

/** Recolours the accent from one admin-chosen colour. Empty keeps the design's own. */
function applyAccent(color: string): void {
  if (!/^#[0-9a-f]{6}$/i.test(color)) return;
  const shades: Record<string, string> = {
    '300': `color-mix(in srgb, ${color} 55%, white)`,
    '400': `color-mix(in srgb, ${color} 80%, white)`,
    '500': `color-mix(in srgb, ${color} 92%, white)`,
    '600': color,
    '700': `color-mix(in srgb, ${color} 80%, black)`,
  };
  for (const [shade, value] of Object.entries(shades)) {
    document.documentElement.style.setProperty(`--color-brand-${shade}`, value);
  }
}

function applyDocument(data: Dict): void {
  applyAccent(page.APPEARANCE.accentColor);

  const description = isObject(data['seo']) ? data['seo']['description'] : undefined;
  if (typeof description === 'string' && description) {
    document.querySelector('meta[name="description"]')?.setAttribute('content', description);
  }
  document.querySelector('link[rel="icon"]')?.setAttribute('href', site.BRAND.logo);
}

function readCache(): Dict | null {
  try {
    const value: unknown = JSON.parse(localStorage.getItem(CACHE_KEY) ?? 'null');
    return isObject(value) ? value : null;
  } catch {
    return null;
  }
}

export async function loadSiteContent(): Promise<void> {
  let data: Dict | null = null;

  try {
    const response = await fetch(URL, {
      cache: 'no-cache',
      headers: { Accept: 'application/json' },
      signal: AbortSignal.timeout(TIMEOUT_MS),
    });
    if (!response.ok) throw new Error(String(response.status));
    const body: unknown = await response.json();
    if (!isObject(body)) throw new Error('unexpected response');
    data = body;
    try {
      localStorage.setItem(CACHE_KEY, JSON.stringify(data));
    } catch {
      // Private windows may refuse storage.
    }
  } catch {
    data = readCache();
  }

  if (data) {
    applySiteContent(data);
    applyDocument(data);
  } else {
    addGrowthLinks();
  }
}
