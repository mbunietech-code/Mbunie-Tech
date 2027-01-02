import { DecimalPipe } from '@angular/common';
import { ChangeDetectionStrategy, Component, computed, signal } from '@angular/core';
import { RouterLink } from '@angular/router';
import { ButtonDirective } from '../../core/directives/button.directive';
import { ESTIMATOR } from '../../data/growth.data';
import { NxPageHero } from '../../shared/components/page-hero/page-hero';

@Component({
  selector: 'nx-estimate-page',
  imports: [RouterLink, DecimalPipe, ButtonDirective, NxPageHero],
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `
    <nx-page-hero [title]="t.title" [description]="t.description" />
    <section class="nx-section">
      <div class="nx-container grid items-start gap-6 lg:grid-cols-[2fr_1fr]">
        <div class="space-y-6">
          <fieldset class="nx-card rounded-md p-6">
            <legend class="font-extrabold">Project type</legend>
            @for (o of t.types; track o.label) {
              <label class="mt-3 flex cursor-pointer items-center gap-3">
                <input type="radio" name="type" [checked]="type() === o.label" (change)="type.set(o.label)" /> <span>{{ o.label }}</span>
              </label>
            }
          </fieldset>
          <fieldset class="nx-card rounded-md p-6">
            <legend class="font-extrabold">Features</legend>
            <div class="grid sm:grid-cols-2">
              @for (o of t.features; track o.label) {
                <label class="mt-3 flex cursor-pointer items-center gap-3">
                  <input type="checkbox" [checked]="picked().has(o.label)" (change)="toggle(o.label)" /> <span>{{ o.label }}</span>
                </label>
              }
            </div>
          </fieldset>
        </div>
        <aside class="nx-card rounded-md p-6 lg:sticky lg:top-24" aria-live="polite">
          <h2 class="nx-h3">Your selection</h2>
          @if (!type()) { <p class="mt-3 text-mist-600">Choose a project type to begin.</p> }
          @else {
            <ul class="mt-3 space-y-1"><li class="font-bold">{{ type() }}</li>@for (f of chosen(); track f.label) { <li>{{ f.label }}</li> }</ul>
            @if (total(); as sum) {
              <p class="mt-4 text-sm text-mist-600">Estimate from</p>
              <p class="text-2xl font-extrabold">{{ t.currency }} {{ sum | number: '1.0-0' }}</p>
              <p class="mt-2 text-sm text-mist-600">{{ t.note }}</p>
            } @else {
              <p class="mt-4 text-sm text-mist-600">Send us this selection and we will reply with a price.</p>
            }
            <a nxButton="primary" class="mt-5 w-full" routerLink="/contact" [queryParams]="{ brief: brief() }">Send to us</a>
          }
        </aside>
      </div>
    </section>
  `,
})
export class EstimatePage {
  protected readonly t = ESTIMATOR;
  protected readonly type = signal('');
  protected readonly picked = signal<ReadonlySet<string>>(new Set());
  protected readonly chosen = computed(() => this.t.features.filter((f) => this.picked().has(f.label)));

  /** Null unless every chosen item has a price, so a partial sum is never shown. */
  protected readonly total = computed(() => {
    const items = [this.t.types.find((o) => o.label === this.type()), ...this.chosen()];
    return items.every((o) => o && o.price > 0) ? items.reduce((sum, o) => sum + o!.price, 0) : null;
  });

  protected readonly brief = computed(() =>
    `I would like a quote for: ${this.type()}.${this.chosen().length ? ` Features: ${this.chosen().map((f) => f.label).join(', ')}.` : ''}`);

  protected toggle(label: string): void {
    this.picked.update((set) => {
      const next = new Set(set);
      if (!next.delete(label)) next.add(label);
      return next;
    });
  }
}
