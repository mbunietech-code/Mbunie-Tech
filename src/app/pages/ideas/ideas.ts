import { alertDialog, notify } from '../../core/alerts';
import { ChangeDetectionStrategy, Component, inject, signal } from '@angular/core';
import { Title } from '@angular/platform-browser';
import { FormBuilder, ReactiveFormsModule, Validators, type AbstractControl } from '@angular/forms';
import { RouterLink } from '@angular/router';
import { ButtonDirective } from '../../core/directives/button.directive';
import { RevealDirective } from '../../core/directives/reveal.directive';
import { IDEAS_PAGE } from '../../data/page-content.data';
import { BRAND, CONTACT_INFO } from '../../data/site.data';
import { NxIcon } from '../../shared/components/nx-icon/nx-icon';
import { NxPageHero } from '../../shared/components/page-hero/page-hero';
import { NxCtaBand } from '../../shared/components/cta-band/cta-band';

@Component({
  selector: 'nx-ideas-page',
  imports: [RouterLink, ReactiveFormsModule, ButtonDirective, RevealDirective, NxIcon, NxPageHero, NxCtaBand],
  changeDetection: ChangeDetectionStrategy.OnPush,
  templateUrl: './ideas.html',
})
export class IdeasPage {
  private readonly fb = inject(FormBuilder);

  protected readonly c = IDEAS_PAGE;
  protected readonly brand = BRAND;
  protected readonly contact = CONTACT_INFO;
  protected readonly categories = [
    'Product idea',
    'Business problem to solve',
    'Partnership',
    'Community project',
    'Something else',
  ];

  protected readonly form = this.fb.nonNullable.group({
    name: ['', [Validators.required, Validators.minLength(2), Validators.maxLength(120)]],
    email: ['', [Validators.required, Validators.email]],
    phone: ['', [Validators.maxLength(40)]],
    category: ['', Validators.required],
    title: ['', [Validators.required, Validators.minLength(3), Validators.maxLength(160)]],
    description: ['', [Validators.required, Validators.minLength(30), Validators.maxLength(5000)]],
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
    category: { required: 'Choose the closest category.' },
    title: {
      required: 'Give your idea a short title.',
      minlength: 'A few more characters help, 3 minimum.',
      maxlength: 'Keep the title under 160 characters.',
    },
    description: {
      required: 'Describe the idea in a few sentences.',
      minlength: 'A little more detail helps, 30 characters minimum.',
      maxlength: 'That is more than we can read in one go, 5000 characters max.',
    },
    consent: { required: 'Please confirm we may contact you about this idea.' },
  };

  protected readonly submitting = signal(false);
  protected readonly submitted = signal(false);
  protected readonly success = signal(false);
  protected readonly failure = signal('');
  protected readonly attachment = signal<File | null>(null);
  protected readonly attachmentError = signal('');

  constructor() {
    inject(Title).setTitle(`Share an idea | ${BRAND.name}`);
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

  protected onAttachment(event: Event): void {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0] ?? null;
    this.attachmentError.set('');
    if (!file) {
      this.attachment.set(null);
      return;
    }
    const ext = file.name.toLowerCase().split('.').pop() ?? '';
    if (!['pdf', 'png', 'jpg', 'jpeg', 'webp', 'doc', 'docx'].includes(ext)) {
      this.attachmentError.set('Upload a PDF, image (PNG, JPG, WebP) or Word document.');
      this.attachment.set(null);
      input.value = '';
      return;
    }
    if (file.size > 5 * 1024 * 1024) {
      this.attachmentError.set('That file is larger than 5 MB.');
      this.attachment.set(null);
      input.value = '';
      return;
    }
    this.attachment.set(file);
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
    const website = document.querySelector<HTMLInputElement>('#idea-website')?.value ?? '';
    const value = this.form.getRawValue();
    const payload = new FormData();
    payload.append('name', value.name);
    payload.append('email', value.email);
    payload.append('phone', value.phone);
    payload.append('category', value.category);
    payload.append('title', value.title);
    payload.append('description', value.description);
    payload.append('consent', value.consent ? '1' : '0');
    payload.append('website', website);
    const file = this.attachment();
    if (file) payload.append('attachment', file, file.name);

    try {
      const response = await fetch('/api/ideas/submit', {
        method: 'POST',
        headers: { Accept: 'application/json' },
        body: payload,
      });
      if (!response.ok) throw new Error(String(response.status));

      this.success.set(true);
      void alertDialog('success', 'Idea sent', `Thank you, ${value.name}. Your idea "${value.title}" was received.`);
      this.form.reset({ name: '', email: '', phone: '', category: '', title: '', description: '', consent: false });
      this.attachment.set(null);
      this.attachmentError.set('');
      this.submitted.set(false);
    } catch {
      this.failure.set(`Your idea was not sent. Please try again, or email ${this.contact.email}.`);
      void alertDialog('error', 'Idea not sent', this.failure());
    } finally {
      this.submitting.set(false);
    }
  }

  protected reset(): void {
    this.success.set(false);
    this.submitted.set(false);
    this.failure.set('');
    this.attachmentError.set('');
  }
}
