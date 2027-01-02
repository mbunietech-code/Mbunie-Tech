import { DatePipe } from '@angular/common';
import { ChangeDetectionStrategy, Component } from '@angular/core';
import { RouterLink } from '@angular/router';
import { BLOG_PAGE, POSTS } from '../../data/growth.data';
import { NxPageHero } from '../../shared/components/page-hero/page-hero';

@Component({
  selector: 'nx-blog-page',
  imports: [RouterLink, DatePipe, NxPageHero],
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `
    <nx-page-hero [title]="page.title" [description]="page.description" />
    <section class="nx-section">
      <ul class="nx-container grid gap-5 md:grid-cols-2 lg:grid-cols-3">
        @for (post of posts; track post.slug) {
          <li>
            <a class="nx-card block h-full overflow-hidden rounded-md" [routerLink]="['/blog', post.slug]">
              @if (post.image) { <img class="aspect-video w-full object-cover" [src]="post.image" alt="" loading="lazy" /> }
              <div class="p-5">
                @if (post.date) { <p class="text-xs text-mist-600">{{ post.date | date: 'd MMM y' }}</p> }
                <h2 class="nx-h3 mt-2">{{ post.title }}</h2>
                <p class="mt-2 text-mist-600">{{ post.summary }}</p>
              </div>
            </a>
          </li>
        } @empty { <li class="text-mist-600">No articles yet. Please check back soon.</li> }
      </ul>
    </section>
  `,
})
export class BlogPage {
  protected readonly page = BLOG_PAGE;
  /** Newest first; dates are written as YYYY-MM-DD. */
  protected readonly posts = POSTS.filter((p) => p.published).sort((a, b) => b.date.localeCompare(a.date));
}
