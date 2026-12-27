import { DOCUMENT } from '@angular/common';
import { Injectable, inject, signal } from '@angular/core';

export type Language = 'en' | 'sw';

const KEY = 'nx-lang';
const ATTRIBUTES = ['placeholder', 'aria-label', 'title', 'alt'] as const;
const SKIP = 'script, style, textarea, [contenteditable], [data-no-i18n]';

interface Translated { source: string; shown: string }

/**
 * Translates the rendered public pages. English stays the source in templates and in
 * admin-edited content; text with no Kiswahili entry is simply shown in English.
 * The admin dashboard is left untouched.
 */
@Injectable({ providedIn: 'root' })
export class LanguageService {
  private readonly document = inject(DOCUMENT);
  private readonly texts = new WeakMap<Node, Translated>();
  private readonly attributes = new WeakMap<Element, Map<string, Translated>>();
  private dictionary: Readonly<Record<string, string>> = {};
  private observer: MutationObserver | undefined;

  readonly current = signal<Language>(this.saved());

  start(): void {
    if (this.current() === 'sw') void this.apply('sw');
  }

  async apply(language: Language): Promise<void> {
    this.current.set(language);
    try { localStorage.setItem(KEY, language); } catch { /* private browsing */ }
    this.document.documentElement.lang = language;

    // The dictionary is only downloaded by people who read in Kiswahili.
    if (language === 'sw' && !Object.keys(this.dictionary).length) {
      this.dictionary = (await import('./sw')).SW;
      if (this.current() !== 'sw') return;
    }

    this.observer?.disconnect();
    this.walk(this.document.documentElement);
    if (language !== 'sw') return;

    this.observer = new MutationObserver((records) => {
      for (const record of records) {
        if (record.type === 'characterData') this.text(record.target);
        else if (record.type === 'attributes') this.element(record.target as Element);
        else record.addedNodes.forEach((node) => this.walk(node));
      }
    });
    this.observer.observe(this.document.documentElement, {
      subtree: true,
      childList: true,
      characterData: true,
      attributes: true,
      attributeFilter: [...ATTRIBUTES],
    });
  }

  private saved(): Language {
    try { return localStorage.getItem(KEY) === 'sw' ? 'sw' : 'en'; } catch { return 'en'; }
  }

  private walk(node: Node): void {
    if (node.nodeType === Node.TEXT_NODE) {
      this.text(node);
      return;
    }
    if (node.nodeType !== Node.ELEMENT_NODE) return;
    const element = node as Element;
    if (element.matches(SKIP) && element.tagName !== 'TEXTAREA') return;
    this.element(element);
    element.childNodes.forEach((child) => this.walk(child));
  }

  private lookup(source: string): string {
    if (this.current() !== 'sw') return source;
    const key = source.replace(/\s+/g, ' ').trim();
    const found = this.dictionary[key];
    if (found === undefined) return source;
    // Keep the spacing around the original so words do not run together.
    return source.match(/^\s*/)![0] + found + source.match(/\s*$/)![0];
  }

  private text(node: Node): void {
    const parent = node.parentElement;
    if (!parent || parent.closest(SKIP) || this.isAdmin()) return;
    const value = node.nodeValue ?? '';
    const known = this.texts.get(node);
    const source = known && known.shown === value ? known.source : value;
    const shown = this.lookup(source);
    this.texts.set(node, { source, shown });
    if (shown !== value) node.nodeValue = shown;
  }

  private element(element: Element): void {
    if (this.isAdmin() || element.closest('[data-no-i18n]')) return;
    for (const name of ATTRIBUTES) {
      const value = element.getAttribute(name);
      if (value === null) continue;
      const store = this.attributes.get(element) ?? new Map<string, Translated>();
      const known = store.get(name);
      const source = known && known.shown === value ? known.source : value;
      const shown = this.lookup(source);
      store.set(name, { source, shown });
      this.attributes.set(element, store);
      if (shown !== value) element.setAttribute(name, shown);
    }
  }

  private isAdmin(): boolean {
    return this.document.location.pathname.startsWith('/admin');
  }
}
