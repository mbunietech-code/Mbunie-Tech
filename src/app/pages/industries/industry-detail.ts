import { ChangeDetectionStrategy, Component, computed, effect, inject, input } from '@angular/core';
import { Title } from '@angular/platform-browser';
import { RouterLink } from '@angular/router';
import { INDUSTRIES } from '../../data/growth.data';
import { BRAND } from '../../data/site.data';
import { NxCtaBand } from '../../shared/components/cta-band/cta-band';
import { NxPageHero } from '../../shared/components/page-hero/page-hero';

@Component({
  selector: 'nx-industry-detail-page',
  imports: [RouterLink, NxPageHero, NxCtaBand],
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `
    @if (item(); as i) {
      <nx-page-hero [title]="i.title" [description]="i.summary" />
      <section class="nx-section">
        <div class="nx-container grid gap-8 md:grid-cols-2">
          @for (block of [{ title: 'Common challenges', lines: i.challenges }, { title: 'What we can build', lines: i.solutions }]; track block.title) {
            <div class="nx-card rounded-md p-6">
              <h2 class="nx-h3">{{ block.title }}</h2>
              <ul class="mt-4 list-disc space-y-2 pl-5">@for (line of block.lines; track $index) { <li>{{ line }}</li> }</ul>
            </div>
          }
        </div>
      </section>
      <nx-cta-band title="Talk to us about your organisation" description="A short call is enough to start." />
    } @else {
      <nx-page-hero title="Industry not found" />
      <div class="nx-container py-10"><a class="text-brand-600 underline" routerLink="/industries">All industries</a></div>
    }
  `,
})
export class IndustryDetailPage {
  readonly slug = input('');
  protected readonly item = computed(() => INDUSTRIES.find((i) => i.slug === this.slug()));
  private readonly title = inject(Title);

  constructor() {
    effect(() => this.title.setTitle(`${this.item()?.title ?? 'Industry not found'} | ${BRAND.name}`));
  }
}
