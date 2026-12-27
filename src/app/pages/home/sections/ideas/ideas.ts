import { ChangeDetectionStrategy, Component, inject } from '@angular/core';
import { Title } from '@angular/platform-browser';
import { ReactiveFormsModule } from '@angular/forms';
import { RouterLink } from '@angular/router';
import { ButtonDirective } from '../../../../core/directives/button.directive';
import { NxIcon } from '../../../../shared/components/nx-icon/nx-icon';
import { IdeasPage } from '../../../ideas/ideas';

/** The idea submission form on the landing page. Shown only while ideas are switched on. */
@Component({
  selector: 'nx-home-ideas',
  imports: [ReactiveFormsModule, RouterLink, ButtonDirective, NxIcon],
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `
    <section id="ideas" class="bg-mist-50 py-10 sm:py-14">
      <div class="nx-container grid gap-8 lg:grid-cols-12 lg:gap-12">
        <div class="lg:col-span-5">
          <p class="nx-eyebrow nx-eyebrow--light">Share an idea</p>
          <h2 class="nx-h2 mt-4 text-ink-950">{{ c.heroTitle }}</h2>
          <p class="nx-lede mt-4 text-mist-600">
            Tell us the problem you see and who it affects. A senior member of the team reads every submission and replies honestly.
          </p>
          <p class="mt-6 text-sm text-mist-600">
            Have a sketch or document?
            <a routerLink="/ideas" class="nx-inline-link">Attach it on the idea page</a>
          </p>
        </div>

        <div class="nx-card p-6 sm:p-8 lg:col-span-7">
          @if (success()) {
            <div class="py-6 text-center" role="status">
              <h3 class="nx-h4 text-ink-950">{{ c.successTitle }}</h3>
              <p class="mt-2 text-sm text-mist-600">{{ c.successText }}</p>
              <button type="button" nxButton="primary" class="mt-5" (click)="reset()">Share another idea</button>
            </div>
          } @else {
            <form [formGroup]="form" (ngSubmit)="submit()" novalidate class="space-y-4">
              <div class="hidden" aria-hidden="true">
                <label>Website <input id="idea-website" type="text" tabindex="-1" autocomplete="off" /></label>
              </div>
              <div class="grid gap-4 sm:grid-cols-2">
                <div>
                  <label class="nx-label" for="home-idea-name">Full name *</label>
                  <input id="home-idea-name" class="nx-field" formControlName="name" autocomplete="name" [attr.aria-invalid]="invalid(f.name)" />
                  @if (error(f.name, messages['name']); as m) { <p class="nx-field-error">{{ m }}</p> }
                </div>
                <div>
                  <label class="nx-label" for="home-idea-email">Email *</label>
                  <input id="home-idea-email" type="email" class="nx-field" formControlName="email" autocomplete="email" [attr.aria-invalid]="invalid(f.email)" />
                  @if (error(f.email, messages['email']); as m) { <p class="nx-field-error">{{ m }}</p> }
                </div>
              </div>
              <div class="grid gap-4 sm:grid-cols-2">
                <div>
                  <label class="nx-label" for="home-idea-category">Kind of idea *</label>
                  <select id="home-idea-category" class="nx-field" formControlName="category" [attr.aria-invalid]="invalid(f.category)">
                    <option value="" disabled>Choose a category</option>
                    @for (category of categories; track category) { <option [value]="category">{{ category }}</option> }
                  </select>
                  @if (error(f.category, messages['category']); as m) { <p class="nx-field-error">{{ m }}</p> }
                </div>
                <div>
                  <label class="nx-label" for="home-idea-title">Short title *</label>
                  <input id="home-idea-title" class="nx-field" formControlName="title" [attr.aria-invalid]="invalid(f.title)" />
                  @if (error(f.title, messages['title']); as m) { <p class="nx-field-error">{{ m }}</p> }
                </div>
              </div>
              <div>
                <label class="nx-label" for="home-idea-description">Tell us about it *</label>
                <textarea id="home-idea-description" class="nx-field min-h-[7.5rem]" formControlName="description" [attr.aria-invalid]="invalid(f.description)"></textarea>
                @if (error(f.description, messages['description']); as m) { <p class="nx-field-error">{{ m }}</p> }
              </div>
              <div>
                <label class="flex cursor-pointer items-start gap-2.5 text-sm text-mist-600">
                  <input type="checkbox" class="mt-0.5 h-4 w-4 shrink-0 accent-brand-500" formControlName="consent" />
                  <span>{{ c.consent }} *</span>
                </label>
                @if (error(f.consent, messages['consent']); as m) { <p class="nx-field-error">{{ m }}</p> }
              </div>
              @if (failure()) { <p class="nx-field-error" role="alert">{{ failure() }}</p> }
              <button type="submit" nxButton="primary" class="w-full sm:w-auto" [disabled]="submitting()">
                {{ submitting() ? 'Sending…' : 'Submit idea' }}
                <nx-icon name="send" [size]="16" />
              </button>
            </form>
          }
        </div>
      </div>
    </section>
  `,
})
export class IdeasSection extends IdeasPage {
  constructor() {
    // The page class sets its own tab title; on the landing page keep the home title.
    const title = inject(Title);
    const before = title.getTitle();
    super();
    title.setTitle(before);
  }
}
