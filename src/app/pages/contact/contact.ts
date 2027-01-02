import { alertDialog, notify } from '../../core/alerts';
import { ChangeDetectionStrategy, Component, inject, signal } from '@angular/core';
import { DomSanitizer } from '@angular/platform-browser';
import { ActivatedRoute, RouterLink } from '@angular/router';
import { FormBuilder, ReactiveFormsModule, Validators, type AbstractControl } from '@angular/forms';
import { ButtonDirective } from '../../core/directives/button.directive';
import { RevealDirective } from '../../core/directives/reveal.directive';
import { ICONS } from '../../core/icons';
import { CONTACT_INFO, SOCIAL_LINKS } from '../../data/site.data';
import { SERVICES } from '../../data/services.data';
import { NxIcon } from '../../shared/components/nx-icon/nx-icon';
import { NxSocialIcon } from '../../shared/components/nx-social-icon/nx-social-icon';
import { CONTACT_PAGE } from '../../data/page-content.data';

/** Contact page. Enquiries are delivered to the admin system's inbox. */
@Component({
  selector: 'nx-contact-page',
  imports: [RouterLink, ReactiveFormsModule, ButtonDirective, RevealDirective, NxIcon, NxSocialIcon],
  changeDetection: ChangeDetectionStrategy.OnPush,
  templateUrl: './contact.html',
})
export class ContactPage {
  private readonly fb = inject(FormBuilder);
  protected readonly t = CONTACT_PAGE;

  protected readonly socials = SOCIAL_LINKS;
  protected readonly address = CONTACT_INFO.location;
  // The address comes from our own content settings and is URL-encoded into a fixed host.
  protected readonly mapUrl = inject(DomSanitizer).bypassSecurityTrustResourceUrl(
    `https://maps.google.com/maps?q=${encodeURIComponent(CONTACT_INFO.location)}&z=14&output=embed`,
  );
  protected readonly directionsUrl = `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(CONTACT_INFO.location)}`;
  protected readonly services = SERVICES.map((service) => service.title);

  protected readonly channels = [
    { icon: ICONS.mail, value: CONTACT_INFO.email, href: `mailto:${CONTACT_INFO.email}` },
    {
      icon: ICONS.phone,
      value: CONTACT_INFO.phone,
      href: `tel:${CONTACT_INFO.phone.replace(/[^\d+]/g, '')}`,
    },
    { icon: ICONS.mapPin, value: CONTACT_INFO.location, href: null },
    { icon: ICONS.clock, value: CONTACT_INFO.hours, href: null },
  ];

  /** Error copy per control, keyed by validator name. */
  protected readonly messages: Record<string, Record<string, string>> = {
    name: {
      required: 'Please tell us your name.',
      minlength: 'At least 2 characters, please.',
      maxlength: 'That name is a little long, 80 characters max.',
    },
    email: {
      required: 'We need an email to reply to.',
      email: 'That does not look like a valid email address.',
    },
    service: { required: 'Pick the closest service, or choose “Not sure yet”.' },
    message: {
      required: 'Tell us a little about the project.',
      minlength: 'A few more words help, 20 characters minimum.',
      maxlength: 'That is more than we can read in one go, 2000 characters max.',
    },
    consent: { required: 'Please confirm we may reply to your enquiry.' },
  };

  protected readonly form = this.fb.nonNullable.group({
    name: ['', [Validators.required, Validators.minLength(2), Validators.maxLength(80)]],
    email: ['', [Validators.required, Validators.email]],
    service: ['', Validators.required],
    message: ['', [Validators.required, Validators.minLength(20), Validators.maxLength(2000)]],
    consent: [false, Validators.requiredTrue],
  });

  constructor() {
    // The estimate page sends the visitor here with their selection.
    const brief = inject(ActivatedRoute).snapshot.queryParamMap.get('brief');
    if (brief) this.form.controls.message.setValue(brief.slice(0, 2000));
  }

  protected readonly submitting = signal(false);
  protected readonly submitted = signal(false);
  protected readonly success = signal(false);
  protected readonly failure = signal('');

  protected get f(): typeof this.form.controls {
    return this.form.controls;
  }

  /** First failing validator's message, shown only after interaction. */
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
      void notify.warning('Please complete the highlighted fields.');
      return;
    }

    if (this.submitting()) return;
    this.submitting.set(true);
    this.failure.set('');
    void this.send();
  }

  private async send(): Promise<void> {
    const website = document.querySelector<HTMLInputElement>('#contact-website')?.value ?? '';

    const sent = this.form.getRawValue();

    try {
      const response = await fetch('/api/contact', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        body: JSON.stringify({ ...sent, website }),
      });
      if (!response.ok) throw new Error(String(response.status));

      this.success.set(true);
      void alertDialog('success', 'Message sent', `Thank you, ${sent.name}. Your message was sent and we will reply to ${sent.email}.`);
      this.form.reset({ name: '', email: '', service: '', message: '', consent: false });
      this.submitted.set(false);
    } catch {
      this.failure.set(`Your message was not sent. Please try again, or email ${CONTACT_INFO.email}.`);
      void alertDialog('error', 'Message not sent', this.failure());
    } finally {
      this.submitting.set(false);
    }
  }

  protected reset(): void {
    this.success.set(false);
    this.submitted.set(false);
  }
}
