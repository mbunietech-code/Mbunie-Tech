import { ChangeDetectionStrategy, Component, computed, inject, signal } from '@angular/core';
import { FormBuilder, ReactiveFormsModule, Validators } from '@angular/forms';
import { RouterLink } from '@angular/router';
import { ButtonDirective } from '../../core/directives/button.directive';
import { NxIcon } from '../../shared/components/nx-icon/nx-icon';
import { SERVICES } from '../../data/services.data';

interface Day { date: string; times: string[] }

/** Consultation booking: pick a day, pick a time, leave contact details. */
@Component({
  selector: 'nx-booking-page',
  imports: [ReactiveFormsModule, RouterLink, ButtonDirective, NxIcon],
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `
    <section class="relative overflow-hidden border-b border-white/10 bg-ink-950 nx-photo-bg nx-photo-bg--calm">
      <div class="nx-container relative pb-8 pt-24 sm:pt-28">
        <h1 class="nx-h2 max-w-2xl text-white">Book a consultation</h1>
        <p class="mt-3 max-w-2xl text-[0.95rem] leading-relaxed text-mist-400">
          Choose a day and time that suits you. We confirm every booking by email or phone.
        </p>
      </div>
    </section>

    <section class="bg-mist-50 py-10 sm:py-14">
      <div class="nx-container max-w-4xl">
        @if (done(); as booked) {
          <div class="nx-card rounded-2xl p-8 text-center" role="status">
            <h2 class="nx-h4 text-ink-950">Request received</h2>
            <p class="mx-auto mt-3 max-w-md text-sm leading-relaxed text-mist-600">
              You asked for <strong>{{ booked }}</strong> (East Africa Time). We will confirm it shortly.
            </p>
            <a routerLink="/" nxButton="ghost-light" nxButtonSize="sm" class="mt-6">Back to home</a>
          </div>
        } @else {
          <form [formGroup]="form" (ngSubmit)="submit()" novalidate class="space-y-6">
            <div class="nx-card rounded-2xl p-5 sm:p-8">
              <h2 class="nx-h4 text-ink-950">1. Choose a day</h2>
              @if (loading()) {
                <p class="mt-4 text-sm text-mist-600" role="status">Loading open times…</p>
              } @else if (loadFailed()) {
                <p class="nx-field-error mt-4" role="alert">Open times could not be loaded.</p>
                <button type="button" class="nx-inline-link mt-2 text-sm" (click)="load()">Try again</button>
              } @else if (!days().length) {
                <p class="mt-4 text-sm text-mist-600">No open times at the moment. <a routerLink="/contact" class="nx-inline-link">Contact us</a> instead.</p>
              } @else {
                <div class="nx-slot-grid mt-4" role="group" aria-label="Day">
                  @for (day of days(); track day.date) {
                    <button type="button" class="nx-slot" [attr.aria-pressed]="day.date === date()" (click)="pickDay(day.date)">
                      <span class="nx-slot-small">{{ weekday(day.date) }}</span>
                      <span>{{ short(day.date) }}</span>
                    </button>
                  }
                </div>
              }

              @if (times().length) {
                <h2 class="nx-h4 mt-8 text-ink-950">2. Choose a time <span class="text-sm font-medium text-mist-600">(East Africa Time)</span></h2>
                <div class="nx-slot-grid mt-4" role="group" aria-label="Time">
                  @for (t of times(); track t) {
                    <button type="button" class="nx-slot" [attr.aria-pressed]="t === time()" (click)="time.set(t)">{{ t }}</button>
                  }
                </div>
              }
            </div>

            <div class="nx-card rounded-2xl p-5 sm:p-8">
              <h2 class="nx-h4 text-ink-950">3. Your details</h2>
              <div class="hidden" aria-hidden="true">
                <label>Website <input id="booking-website" type="text" tabindex="-1" autocomplete="off" /></label>
              </div>
              <div class="mt-5 grid gap-4 sm:grid-cols-2">
                <div>
                  <label class="nx-label" for="booking-name">Full name *</label>
                  <input id="booking-name" type="text" class="nx-field" formControlName="name" autocomplete="name" />
                </div>
                <div>
                  <label class="nx-label" for="booking-email">Email address *</label>
                  <input id="booking-email" type="email" class="nx-field" formControlName="email" autocomplete="email" />
                </div>
                <div>
                  <label class="nx-label" for="booking-phone">Phone (optional)</label>
                  <input id="booking-phone" type="tel" class="nx-field" formControlName="phone" autocomplete="tel" />
                </div>
                <div>
                  <label class="nx-label" for="booking-topic">Topic *</label>
                  <select id="booking-topic" class="nx-field" formControlName="topic">
                    <option value="">Select a topic</option>
                    @for (s of topics; track s) { <option [value]="s">{{ s }}</option> }
                    <option value="Not sure yet">Not sure yet</option>
                  </select>
                </div>
              </div>
              <div class="mt-4">
                <label class="nx-label" for="booking-message">Anything we should know? (optional)</label>
                <textarea id="booking-message" rows="4" class="nx-field" formControlName="message" maxlength="2000"></textarea>
              </div>
              <label class="mt-4 flex cursor-pointer items-start gap-2.5 text-sm leading-relaxed text-mist-600" for="booking-consent">
                <input id="booking-consent" type="checkbox" class="mt-0.5 h-4 w-4 shrink-0 accent-brand-500" formControlName="consent" />
                <span>I agree that MbunieTech may store these details and contact me about this booking. *</span>
              </label>
              @if (failure()) { <p class="nx-field-error mt-4" role="alert"><nx-icon name="info" [size]="13" /> {{ failure() }}</p> }
              <button type="submit" nxButton="primary" class="mt-5 w-full sm:w-auto" [disabled]="submitting()">
                {{ submitting() ? 'Booking…' : 'Book consultation' }}
              </button>
            </div>
          </form>
        }
      </div>
    </section>
  `,
})
export class BookingPage {
  protected readonly topics = SERVICES.map((s) => s.title);
  protected readonly form = inject(FormBuilder).nonNullable.group({
    name: ['', [Validators.required, Validators.minLength(2), Validators.maxLength(120)]],
    email: ['', [Validators.required, Validators.email]],
    phone: ['', Validators.maxLength(40)],
    topic: ['', Validators.required],
    message: ['', Validators.maxLength(2000)],
    consent: [false, Validators.requiredTrue],
  });
  protected readonly days = signal<Day[]>([]);
  protected readonly date = signal('');
  protected readonly time = signal('');
  protected readonly times = computed(() => this.days().find((d) => d.date === this.date())?.times ?? []);
  protected readonly loading = signal(true);
  protected readonly loadFailed = signal(false);
  protected readonly submitting = signal(false);
  protected readonly failure = signal('');
  protected readonly done = signal('');

  constructor() {
    void this.load();
  }

  protected async load(): Promise<void> {
    this.loading.set(true);
    this.loadFailed.set(false);
    try {
      const response = await fetch('/api/booking/slots', { headers: { Accept: 'application/json' } });
      if (!response.ok) throw new Error(String(response.status));
      this.days.set(((await response.json()) as { days: Day[] }).days);
    } catch {
      this.loadFailed.set(true);
    } finally {
      this.loading.set(false);
    }
  }

  protected pickDay(date: string): void {
    this.date.set(date);
    this.time.set('');
  }

  // Noon UTC keeps the calendar day the same in every visitor's timezone.
  protected weekday(date: string): string {
    return new Date(`${date}T12:00:00Z`).toLocaleDateString(document.documentElement.lang || 'en', { weekday: 'short', timeZone: 'UTC' });
  }

  protected short(date: string): string {
    return new Date(`${date}T12:00:00Z`).toLocaleDateString(document.documentElement.lang || 'en', { day: 'numeric', month: 'short', timeZone: 'UTC' });
  }

  protected async submit(): Promise<void> {
    if (this.submitting()) return;
    this.failure.set('');
    if (!this.date() || !this.time()) {
      this.failure.set('Choose a day and a time.');
      return;
    }
    if (this.form.invalid) {
      this.form.markAllAsTouched();
      this.failure.set('Fill in your name, a valid email and a topic, then tick the consent box.');
      return;
    }
    this.submitting.set(true);
    const website = document.querySelector<HTMLInputElement>('#booking-website')?.value ?? '';
    const value = this.form.getRawValue();
    try {
      const response = await fetch('/api/booking', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        body: JSON.stringify({ ...value, consent: value.consent ? '1' : '0', date: this.date(), time: this.time(), website }),
      });
      if (response.status === 422) {
        const data = (await response.json()) as { errors?: Record<string, string[]> };
        this.failure.set(Object.values(data.errors ?? {})[0]?.[0] ?? 'Please check your details.');
        if (data.errors?.['time']) {
          this.time.set('');
          await this.load();
        }
        return;
      }
      if (!response.ok) throw new Error(String(response.status));
      this.done.set(`${this.weekday(this.date())} ${this.short(this.date())}, ${this.time()}`);
    } catch {
      this.failure.set('Your booking was not sent. Please try again.');
    } finally {
      this.submitting.set(false);
    }
  }
}
