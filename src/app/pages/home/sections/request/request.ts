import { ChangeDetectionStrategy, Component } from '@angular/core';
import { ReactiveFormsModule } from '@angular/forms';
import { ButtonDirective } from '../../../../core/directives/button.directive';
import { HOME } from '../../../../data/page-content.data';
import { NxIcon } from '../../../../shared/components/nx-icon/nx-icon';
import { ContactPage } from '../../../contact/contact';

/** "Tell us what you are building": the contact enquiry form, on the landing page. */
@Component({
  selector: 'nx-home-request',
  imports: [ReactiveFormsModule, ButtonDirective, NxIcon],
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `
    <section id="request" class="relative overflow-hidden bg-ink-950 nx-photo-bg nx-photo-bg--one">
      <div class="nx-container relative grid gap-8 py-10 sm:py-14 lg:grid-cols-12 lg:gap-12">
        <div class="lg:col-span-5">
          <h2 class="nx-h2 text-white">{{ cta.title }}</h2>
          <p class="nx-lede mt-4 text-mist-300">{{ cta.description }}</p>
        </div>

        <div class="nx-card rounded-2xl p-6 sm:p-8 lg:col-span-7">
          @if (success()) {
            <div class="py-6 text-center" role="status">
              <h3 class="nx-h4 text-ink-950">{{ t.successTitle }}</h3>
              <p class="mt-2 text-sm text-mist-600">{{ t.successText }}</p>
              <button type="button" nxButton="primary" class="mt-5" (click)="reset()">Send another request</button>
            </div>
          } @else {
            <form [formGroup]="form" (ngSubmit)="submit()" novalidate class="space-y-4">
              <div class="hidden" aria-hidden="true">
                <label>Website <input id="contact-website" type="text" tabindex="-1" autocomplete="off" /></label>
              </div>
              <div class="grid gap-4 sm:grid-cols-2">
                <div>
                  <label class="nx-label" for="req-name">Full name *</label>
                  <input id="req-name" class="nx-field" formControlName="name" autocomplete="name" [attr.aria-invalid]="invalid(f.name)" />
                  @if (error(f.name, messages['name']); as m) { <p class="nx-field-error">{{ m }}</p> }
                </div>
                <div>
                  <label class="nx-label" for="req-email">Email *</label>
                  <input id="req-email" type="email" class="nx-field" formControlName="email" autocomplete="email" [attr.aria-invalid]="invalid(f.email)" />
                  @if (error(f.email, messages['email']); as m) { <p class="nx-field-error">{{ m }}</p> }
                </div>
              </div>
              <div>
                <label class="nx-label" for="req-service">What do you need? *</label>
                <select id="req-service" class="nx-field" formControlName="service" [attr.aria-invalid]="invalid(f.service)">
                  <option value="" disabled>Choose a service</option>
                  @for (service of services; track service) { <option [value]="service">{{ service }}</option> }
                  <option value="Not sure yet">Not sure yet</option>
                </select>
                @if (error(f.service, messages['service']); as m) { <p class="nx-field-error">{{ m }}</p> }
              </div>
              <div>
                <label class="nx-label" for="req-message">What should we build or help you with? *</label>
                <textarea id="req-message" class="nx-field min-h-[7.5rem]" formControlName="message" [attr.aria-invalid]="invalid(f.message)"></textarea>
                @if (error(f.message, messages['message']); as m) { <p class="nx-field-error">{{ m }}</p> }
              </div>
              <div>
                <label class="flex cursor-pointer items-start gap-2.5 text-sm text-mist-600">
                  <input type="checkbox" class="mt-0.5 h-4 w-4 shrink-0 accent-brand-500" formControlName="consent" />
                  <span>{{ t.consent }} *</span>
                </label>
                @if (error(f.consent, messages['consent']); as m) { <p class="nx-field-error">{{ m }}</p> }
              </div>
              @if (failure()) { <p class="nx-field-error" role="alert">{{ failure() }}</p> }
              <button type="submit" nxButton="primary" class="w-full sm:w-auto" [disabled]="submitting()">
                {{ submitting() ? 'Sending…' : 'Send request' }}
                <nx-icon name="send" [size]="16" />
              </button>
            </form>
          }
        </div>
      </div>
    </section>
  `,
})
export class RequestSection extends ContactPage {
  protected readonly cta = HOME.cta;
}
