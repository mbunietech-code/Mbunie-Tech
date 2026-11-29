import { ChangeDetectionStrategy, Component, DestroyRef, inject, signal } from '@angular/core';
import { FormBuilder, ReactiveFormsModule, Validators, type AbstractControl } from '@angular/forms';
import { toSignal } from '@angular/core/rxjs-interop';
import { ButtonDirective } from '../../core/directives/button.directive';
import { RevealDirective } from '../../core/directives/reveal.directive';
import { ICONS } from '../../core/icons';
import { CONTACT_INFO, SOCIAL_LINKS } from '../../data/site.data';
import { SERVICES } from '../../data/services.data';
import { NxCtaBand } from '../../shared/components/cta-band/cta-band';
import { NxIcon } from '../../shared/components/nx-icon/nx-icon';
import { NxPageHero } from '../../shared/components/page-hero/page-hero';
import { NxSocialIcon } from '../../shared/components/nx-social-icon/nx-social-icon';

/**
 * Contact page — 100% client-side. The form validates in the browser and
 * simulates a short round-trip; no network request is ever made.
 */
@Component({
  selector: 'nx-contact-page',
  imports: [ReactiveFormsModule, ButtonDirective, RevealDirective, NxIcon, NxPageHero, NxSocialIcon, NxCtaBand],
  changeDetection: ChangeDetectionStrategy.OnPush,
  templateUrl: './contact.html',
})
export class ContactPage {
  private readonly fb = inject(FormBuilder);
  private readonly destroyRef = inject(DestroyRef);
  private timer: ReturnType<typeof setTimeout> | null = null;

  protected readonly contact = CONTACT_INFO;
  protected readonly socials = SOCIAL_LINKS;
  protected readonly services = SERVICES.map((service) => service.title);
  protected readonly budgets = [
    'Under $25k',
    '$25k – $75k',
    '$75k – $150k',
    '$150k – $400k',
    'Not sure yet',
  ];

  protected readonly channels = [
    { icon: ICONS.mail, label: 'Email', value: CONTACT_INFO.email, href: `mailto:${CONTACT_INFO.email}` },
    {
      icon: ICONS.phone,
      label: 'Phone',
      value: CONTACT_INFO.phone,
      href: `tel:${CONTACT_INFO.phone.replace(/[^\d+]/g, '')}`,
    },
    { icon: ICONS.mapPin, label: 'Studio', value: CONTACT_INFO.location, href: null },
    { icon: ICONS.clock, label: 'Hours', value: CONTACT_INFO.hours, href: null },
  ];

  /** Error copy per control, keyed by validator name. */
  protected readonly messages: Record<string, Record<string, string>> = {
    name: {
      required: 'Please tell us your name.',
      minlength: 'At least 2 characters, please.',
      maxlength: 'That name is a little long — 80 characters max.',
    },
    email: {
      required: 'We need an email to reply to.',
      email: 'That does not look like a valid email address.',
    },
    service: { required: 'Pick the closest service — or choose “Not sure yet”.' },
    message: {
      required: 'Tell us a little about the project.',
      minlength: 'A few more words help — 20 characters minimum.',
      maxlength: 'That is more than we can read in one go — 2000 characters max.',
    },
    consent: { required: 'Please confirm we may reply to your enquiry.' },
  };

  protected readonly form = this.fb.nonNullable.group({
    name: ['', [Validators.required, Validators.minLength(2), Validators.maxLength(80)]],
    email: ['', [Validators.required, Validators.email]],
    company: ['', Validators.maxLength(80)],
    service: ['', Validators.required],
    budget: [''],
    message: ['', [Validators.required, Validators.minLength(20), Validators.maxLength(2000)]],
    consent: [false, Validators.requiredTrue],
  });

  protected readonly status = toSignal(this.form.statusChanges, { initialValue: this.form.status });

  protected readonly submitting = signal(false);
  protected readonly submitted = signal(false);
  protected readonly success = signal(false);

  constructor() {
    this.destroyRef.onDestroy(() => {
      if (this.timer) clearTimeout(this.timer);
    });
  }

  protected get f(): typeof this.form.controls {
    return this.form.controls;
  }

  /**
   * First failing validator's message, but only once the field has been
   * interacted with (or the form was submitted).
   */
  protected error(
    control: AbstractControl | null,
    messages: Record<string, string> = {},
  ): string | null {
    if (!control || control.valid) return null;
    const interacted = control.touched || control.dirty || this.submitted();
    if (!interacted) return null;
    const key = Object.keys(control.errors ?? {})[0];
    if (!key) return null;
    return messages[key] ?? 'Please check this field.';
  }

  protected invalid(control: AbstractControl | null): boolean {
    return !!control?.invalid && (control.touched || control.dirty || this.submitted());
  }

  protected submit(): void {
    this.submitted.set(true);

    if (this.form.invalid) {
      this.form.markAllAsTouched();
      this.form.updateValueAndValidity();
      return;
    }

    this.submitting.set(true);

    // Simulated delivery — this project is frontend-only, so no API call.
    this.timer = setTimeout(() => {
      this.submitting.set(false);
      this.success.set(true);
      this.form.reset({
        name: '',
        email: '',
        company: '',
        service: '',
        budget: '',
        message: '',
        consent: false,
      });
      this.submitted.set(false);
    }, 950);
  }

  protected reset(): void {
    this.success.set(false);
    this.submitted.set(false);
  }
}
