import { ChangeDetectionStrategy, Component, input } from '@angular/core';

/**
 * Reusable section header: heading and optional supporting copy.
 * `tone` matches the section background it sits on.
 */
@Component({
  selector: 'nx-section-heading',
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `
    <header class="max-w-3xl" [class.mx-auto]="align() === 'center'" [class.text-center]="align() === 'center'">
      <h2 class="nx-h2" [class.text-white]="tone() === 'dark'" [class.text-ink-950]="tone() === 'light'">
        {{ title() }}
      </h2>
      @if (description()) {
        <p
          class="nx-lede mt-5"
          [class.text-center]="align() === 'center'"
          [class.text-mist-400]="tone() === 'dark'"
          [class.text-mist-600]="tone() === 'light'"
        >
          {{ description() }}
        </p>
      }
      <ng-content />
    </header>
  `,
})
export class NxSectionHeading {
  readonly title = input.required<string>();
  readonly description = input('');
  readonly align = input<'left' | 'center'>('left');
  readonly tone = input<'dark' | 'light'>('dark');
}
