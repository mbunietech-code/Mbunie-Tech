import { alertDialog, notify } from '../../core/alerts';
import { ChangeDetectionStrategy, Component, inject, signal } from '@angular/core';
import { Title } from '@angular/platform-browser';
import { FormBuilder, ReactiveFormsModule, Validators, type AbstractControl } from '@angular/forms';
import { RouterLink } from '@angular/router';
import { ButtonDirective } from '../../core/directives/button.directive';
import { RevealDirective } from '../../core/directives/reveal.directive';
import { CAREERS_PAGE } from '../../data/page-content.data';
import { BRAND, CONTACT_INFO, CORE_VALUES } from '../../data/site.data';
import { NxIcon } from '../../shared/components/nx-icon/nx-icon';
import { NxPageHero } from '../../shared/components/page-hero/page-hero';
import { NxCtaBand } from '../../shared/components/cta-band/cta-band';

@Component({
  selector: 'nx-careers-page',
  imports: [RouterLink, ReactiveFormsModule, ButtonDirective, RevealDirective, NxIcon, NxPageHero, NxCtaBand],
  changeDetection: ChangeDetectionStrategy.OnPush,
  templateUrl: './careers.html',
})
export class CareersPage {
  private readonly fb = inject(FormBuilder);

  protected readonly c = CAREERS_PAGE;
  protected readonly brand = BRAND;
  protected readonly contact = CONTACT_INFO;
  protected readonly values = CORE_VALUES;
  protected readonly roles = [
    'Engineering',
    'Design',
    'Data & Analytics',
    'Cloud & Infrastructure',
    'Product & Delivery',
    'Internship / Volunteer',
    'Other',
  ];

  protected readonly form = this.fb.nonNullable.group({
    name: ['', [Validators.required, Validators.minLength(2), Validators.maxLength(120)]],
    email: ['', [Validators.required, Validators.email]],
    phone: ['', [Validators.maxLength(40)]],
    role: ['', Validators.required],
    portfolio: ['', [Validators.maxLength(255), Validators.pattern(/^(https?:\/\/\S+)?$/)]],
    message: ['', [Validators.required, Validators.minLength(20), Validators.maxLength(3000)]],
    consent: [false, Validators.requiredTrue],
  });

  protected readonly messages: Record<string, Record<string, string>> = {
    name: {
      required: 'Please tell us your name.',
      minlength: 'At least 2 characters, please.',
      maxlength: 'That name is a little long, 120 characters max.',
    },
    email: {
      required: 'We need an email to reply to.',
      email: 'That does not look like a valid email address.',
    },
    phone: { maxlength: 'That phone number is too long, 40 characters max.' },
    role: { required: 'Choose the area you are applying for.' },
    portfolio: { pattern: 'Use a full address starting with https://', maxlength: 'Keep the link under 255 characters.' },
    message: {
      required: 'Tell us briefly about your experience and what you would like to work on.',
      minlength: 'A few more words help, 20 characters minimum.',
      maxlength: 'That is more than we can read in one go, 3000 characters max.',
    },
    consent: { required: 'Please confirm we may review your application.' },
  };

  protected readonly submitting = signal(false);
  protected readonly submitted = signal(false);
  protected readonly success = signal(false);
  protected readonly failure = signal('');
  protected readonly cv = signal<File | null>(null);
  protected readonly cvError = signal('');

  constructor() {
    inject(Title).setTitle(`Careers | ${BRAND.name}`);
  }

  protected get f(): typeof this.form.controls {
    return this.form.controls;
  }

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

  protected onCv(event: Event): void {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0] ?? null;
    this.cvError.set('');
    if (!file) {
      this.cv.set(null);
      return;
    }
    const ext = file.name.toLowerCase().split('.').pop() ?? '';
    if (!['pdf', 'doc', 'docx'].includes(ext)) {
      this.cvError.set('Upload a PDF, DOC or DOCX file.');
      this.cv.set(null);
      input.value = '';
      return;
    }
    if (file.size > 5 * 1024 * 1024) {
      this.cvError.set('That file is larger than 5 MB.');
      this.cv.set(null);
      input.value = '';
      return;
    }
    this.cv.set(file);
  }

  protected submit(): void {
    this.submitted.set(true);

    const file = this.cv();
    if (!file) {
      this.cvError.set('Attach your CV as a PDF, DOC or DOCX file up to 5 MB.');
    }
    if (this.form.invalid || !file) {
      this.form.markAllAsTouched();
      this.form.updateValueAndValidity();
      void notify.warning('Please complete the highlighted fields.');
      return;
    }

    if (this.submitting()) return;
    this.submitting.set(true);
    this.failure.set('');
    void this.send(file);
  }

  private async send(file: File): Promise<void> {
    const website = document.querySelector<HTMLInputElement>('#career-website')?.value ?? '';
    const value = this.form.getRawValue();
    const payload = new FormData();
    payload.append('name', value.name);
    payload.append('email', value.email);
    payload.append('phone', value.phone);
    payload.append('role', value.role);
    payload.append('portfolio', value.portfolio);
    payload.append('message', value.message);
    payload.append('consent', value.consent ? '1' : '0');
    payload.append('website', website);
    payload.append('cv', file, file.name);

    try {
      const response = await fetch('/api/careers/apply', {
        method: 'POST',
        headers: { Accept: 'application/json' },
        body: payload,
      });
      if (!response.ok) throw new Error(String(response.status));

      this.success.set(true);
      void alertDialog('success', 'Application sent', `Thank you, ${value.name}. Your application for ${value.role} was received.`);
      this.form.reset({ name: '', email: '', phone: '', role: '', portfolio: '', message: '', consent: false });
      this.cv.set(null);
      this.cvError.set('');
      this.submitted.set(false);
    } catch {
      this.failure.set(`Your application was not sent. Please try again, or email ${this.contact.email}.`);
      void alertDialog('error', 'Application not sent', this.failure());
    } finally {
      this.submitting.set(false);
    }
  }

  protected reset(): void {
    this.success.set(false);
    this.submitted.set(false);
    this.failure.set('');
    this.cvError.set('');
  }
}
