import { DatePipe } from '@angular/common';
import { ChangeDetectionStrategy, Component, computed, effect, inject, input } from '@angular/core';
import { Title } from '@angular/platform-browser';
import { RouterLink } from '@angular/router';
import { POSTS } from '../../data/growth.data';
import { BRAND } from '../../data/site.data';
import { NxPageHero } from '../../shared/components/page-hero/page-hero';

@Component({
  selector: 'nx-post-page',
  imports: [RouterLink, DatePipe, NxPageHero],
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `
    @if (post(); as p) {
      <nx-page-hero [title]="p.title" [description]="p.summary" />
      <article class="nx-section">
        <div class="nx-container max-w-3xl space-y-5">
          @if (p.date) { <p class="text-sm text-mist-600">{{ p.date | date: 'd MMMM y' }}</p> }
          @if (p.image) { <img class="w-full rounded-md" [src]="p.image" alt="" /> }
          @for (block of blocks(); track $index) {
            @if (block.heading) { <h2 class="nx-h3">{{ block.text }}</h2> }
            @else { <p class="whitespace-pre-line leading-relaxed">{{ block.text }}</p> }
          }
          <a class="inline-block text-brand-600 underline" routerLink="/blog">All articles</a>
        </div>
      </article>
    } @else {
      <nx-page-hero title="Article not found" />
      <div class="nx-container py-10"><a class="text-brand-600 underline" routerLink="/blog">All articles</a></div>
    }
  `,
})
export class PostPage {
  readonly slug = input('');
  protected readonly post = computed(() => POSTS.find((p) => p.published && p.slug === this.slug()));
  /** Blank lines separate paragraphs; a line starting "## " is a heading. Always plain text. */
  protected readonly blocks = computed(() =>
    (this.post()?.body ?? '').split(/\n\s*\n/).map((b) => b.trim()).filter(Boolean)
      .map((b) => (b.startsWith('## ') ? { heading: true, text: b.slice(3) } : { heading: false, text: b })));
  private readonly title = inject(Title);

  constructor() {
    effect(() => this.title.setTitle(`${this.post()?.title ?? 'Article not found'} | ${BRAND.name}`));
  }
}
