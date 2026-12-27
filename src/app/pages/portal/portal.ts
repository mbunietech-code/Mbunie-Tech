import { alertDialog, confirmAction, notify } from '../../core/alerts';
import { DatePipe } from '@angular/common';
import { ChangeDetectionStrategy, Component, effect, inject, signal } from '@angular/core';
import { FormBuilder, ReactiveFormsModule, Validators } from '@angular/forms';
import { Router } from '@angular/router';
import { ButtonDirective } from '../../core/directives/button.directive';
import { RevealDirective } from '../../core/directives/reveal.directive';
import { ApiRequestError, ClientAuthService, type ClientServiceRequest } from '../../core/services/client-auth.service';
import { SERVICES } from '../../data/services.data';
import { NxIcon } from '../../shared/components/nx-icon/nx-icon';
import { NxPageHero } from '../../shared/components/page-hero/page-hero';

const STATUS_LABELS: Record<string, string> = {
  new: 'Submitted',
  in_progress: 'In progress',
  replied: 'Replied',
  closed: 'Closed',
  spam: 'Closed',
};

@Component({
  selector: 'nx-client-portal-page',
  imports: [DatePipe, ReactiveFormsModule, ButtonDirective, RevealDirective, NxIcon, NxPageHero],
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `
    <nx-page-hero title="Client portal" description="Request a service, follow every request and keep your project details in one place." />

    <section class="bg-mist-50 py-10 sm:py-14">
      <div class="nx-container">
        @if (!auth.ready()) {
          <div class="nx-card mx-auto max-w-lg p-8 text-center text-sm text-mist-600" role="status">Loading your portal…</div>
        } @else if (auth.user(); as user) {
          <div class="grid gap-8 lg:grid-cols-12 lg:gap-10">
            <!-- Request form -->
            <div class="lg:col-span-7" nxReveal>
              <div class="nx-card p-6 sm:p-8">
                <p class="nx-eyebrow nx-eyebrow--light">New request</p>
                <h2 class="nx-h3 mt-3 text-ink-950">Request a service</h2>
                <p class="mt-2 text-sm leading-relaxed text-mist-600">
                  Tell us what you need and we will review it from the admin team. You can track the status below.
                </p>

                @if (notice()) {
                  <p class="mt-5 rounded-lg border border-brand-200 bg-brand-50 p-3 text-sm font-semibold text-brand-700" role="status">
                    {{ notice() }}
                  </p>
                }
                @if (failure()) {
                  <p class="nx-field-error mt-4" role="alert">
                    <nx-icon name="info" [size]="13" />
                    {{ failure() }}
                  </p>
                }

                <form [formGroup]="form" (ngSubmit)="submitRequest()" novalidate class="mt-6 space-y-4">
                  <div>
                    <label class="nx-label" for="req-service">Service *</label>
                    <select id="req-service" class="nx-field" formControlName="service">
                      <option value="" disabled>Choose a service</option>
                      @for (service of services; track service) {
                        <option [value]="service">{{ service }}</option>
                      }
                    </select>
                    @if (error('service')) { <p class="nx-field-error"><nx-icon name="info" [size]="13" /> {{ error('service') }}</p> }
                  </div>

                  <div>
                    <label class="nx-label" for="req-title">Short title *</label>
                    <input id="req-title" type="text" class="nx-field" formControlName="title" maxlength="160" placeholder="e.g. Customer portal redesign" />
                    @if (error('title')) { <p class="nx-field-error"><nx-icon name="info" [size]="13" /> {{ error('title') }}</p> }
                  </div>

                  <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                      <label class="nx-label" for="req-budget">Budget range (optional)</label>
                      <input id="req-budget" type="text" class="nx-field" formControlName="budget" maxlength="80" placeholder="e.g. TZS 5–10 million" />
                    </div>
                    <div>
                      <label class="nx-label" for="req-timeline">Timeline (optional)</label>
                      <input id="req-timeline" type="text" class="nx-field" formControlName="timeline" maxlength="120" placeholder="e.g. Within 3 months" />
                    </div>
                  </div>

                  <div>
                    <label class="nx-label" for="req-message">Project details *</label>
                    <textarea id="req-message" class="nx-field min-h-[8rem]" formControlName="message" maxlength="5000" placeholder="What are you building, what is the problem, and what does success look like?"></textarea>
                    @if (error('message')) { <p class="nx-field-error"><nx-icon name="info" [size]="13" /> {{ error('message') }}</p> }
                  </div>

                  <button type="submit" nxButton="primary" class="w-full sm:w-auto" [disabled]="submitting()">
                    @if (submitting()) {
                      <nx-icon name="loader" [size]="17" class="animate-spin" />
                      Sending…
                    } @else {
                      Send request
                      <nx-icon name="send" [size]="16" />
                    }
                  </button>
                </form>
              </div>
            </div>

            <!-- Account & requests -->
            <div class="space-y-6 lg:col-span-5">
              <div class="nx-card p-6" nxReveal="right">
                <p class="text-xs font-bold uppercase tracking-[0.14em] text-mist-600">Signed in as</p>
                <h2 class="nx-h4 mt-2 break-words text-ink-950">{{ user.name }}</h2>
                <p class="mt-1 break-all text-sm text-mist-600">{{ user.email }}</p>
                <button type="button" nxButton="ghost-light" nxButtonSize="sm" class="mt-4" (click)="signOut()">Sign out</button>
              </div>

              <div class="nx-card p-6" nxReveal="right" nxRevealDelay="100">
                <div class="flex items-center justify-between gap-3">
                  <h2 class="nx-h4 text-ink-950">Your requests</h2>
                  <span class="rounded-full bg-mist-100 px-2.5 py-1 text-xs font-semibold text-mist-700">{{ requests().length }}</span>
                </div>

                @if (loadingRequests()) {
                  <div class="mt-4 space-y-3" role="status" aria-label="Loading requests">
                    <div class="h-20 animate-pulse rounded-lg bg-mist-100"></div>
                    <div class="h-20 animate-pulse rounded-lg bg-mist-100"></div>
                  </div>
                } @else if (requests().length) {
                  <ul class="mt-4 space-y-3">
                    @for (item of requests(); track item.id) {
                      <li class="rounded-lg border border-mist-200 bg-white p-4">
                        <div class="flex flex-wrap items-start justify-between gap-2">
                          <div class="min-w-0">
                            <p class="break-words text-sm font-semibold text-ink-950">{{ item.title }}</p>
                            <p class="mt-0.5 text-xs text-mist-600">{{ item.service }} · {{ item.createdAt | date: 'd MMM y' }}</p>
                          </div>
                          <span class="rounded-full px-2.5 py-1 text-[0.68rem] font-bold uppercase tracking-wider"
                            [class.bg-brand-50]="item.status === 'new'"
                            [class.text-brand-700]="item.status === 'new'"
                            [class.bg-amber-50]="item.status === 'in_progress'"
                            [class.text-amber-800]="item.status === 'in_progress'"
                            [class.bg-emerald-50]="item.status === 'replied'"
                            [class.text-emerald-800]="item.status === 'replied'"
                            [class.bg-mist-100]="item.status === 'closed' || item.status === 'spam'"
                            [class.text-mist-700]="item.status === 'closed' || item.status === 'spam'">
                            {{ label(item.status) }}
                          </span>
                        </div>
                        <p class="mt-2 line-clamp-3 whitespace-pre-line text-sm leading-relaxed text-mist-600">{{ item.message }}</p>
                      </li>
                    }
                  </ul>
                } @else {
                  <p class="mt-4 text-sm leading-relaxed text-mist-600">You have not submitted a request yet. Use the form to send your first one.</p>
                }
              </div>
            </div>
          </div>
        }
      </div>
    </section>
  `,
})
export class ClientPortalPage {
  protected readonly auth = inject(ClientAuthService);
  private readonly fb = inject(FormBuilder);
  private readonly router = inject(Router);
  private loadedFor = 0;

  protected readonly services = SERVICES.map((service) => service.title);
  protected readonly requests = signal<ClientServiceRequest[]>([]);
  protected readonly loadingRequests = signal(false);
  protected readonly submitting = signal(false);
  protected readonly submitted = signal(false);
  protected readonly notice = signal('');
  protected readonly failure = signal('');

  protected readonly form = this.fb.nonNullable.group({
    service: ['', Validators.required],
    title: ['', [Validators.required, Validators.minLength(3), Validators.maxLength(160)]],
    budget: ['', Validators.maxLength(80)],
    timeline: ['', Validators.maxLength(120)],
    message: ['', [Validators.required, Validators.minLength(20), Validators.maxLength(5000)]],
  });

  constructor() {
    effect(() => {
      const ready = this.auth.ready();
      const user = this.auth.user();
      if (!ready) return;
      if (!user) {
        void this.router.navigate(['/login'], { queryParams: { next: '/portal' } });
        return;
      }
      if (user.type !== 'client') {
        void this.router.navigateByUrl('/admin');
        return;
      }
      if (this.loadedFor !== user.id) {
        this.loadedFor = user.id;
        void this.loadRequests();
      }
    });
  }

  protected label(status: string): string {
    return STATUS_LABELS[status] ?? status;
  }

  protected error(field: 'service' | 'title' | 'budget' | 'timeline' | 'message'): string | null {
    const control = this.form.controls[field];
    if (!control.invalid || !(control.touched || control.dirty || this.submitted())) return null;
    const errors = control.errors ?? {};
    if (errors['required']) return 'This field is required.';
    if (errors['minlength']) return `Use at least ${errors['minlength'].requiredLength} characters.`;
    if (errors['maxlength']) return `Use at most ${errors['maxlength'].requiredLength} characters.`;
    return 'Please check this field.';
  }

  private async loadRequests(): Promise<void> {
    this.loadingRequests.set(true);
    try {
      this.requests.set(await this.auth.requests());
    } catch {
      this.failure.set('Your requests could not be loaded right now. Please refresh the page.');
    } finally {
      this.loadingRequests.set(false);
    }
  }

  protected submitRequest(): void {
    this.submitted.set(true);
    this.notice.set('');
    this.failure.set('');
    if (this.form.invalid || this.submitting()) {
      this.form.markAllAsTouched();
      if (this.form.invalid) void notify.warning('Please complete the highlighted fields.');
      return;
    }
    this.submitting.set(true);
    const value = this.form.getRawValue();
    void this.auth
      .createRequest({
        service: value.service,
        title: value.title,
        budget: value.budget,
        timeline: value.timeline,
        message: value.message,
      })
      .then((created) => {
        this.requests.update((list) => [created, ...list]);
        this.form.reset({ service: '', title: '', budget: '', timeline: '', message: '' });
        this.submitted.set(false);
        this.notice.set('Your request has been sent. Our team will review it and update the status here.');
        void notify.success(`Request "${value.title}" sent.`);
      })
      .catch((error: unknown) => {
        if (error instanceof ApiRequestError && error.status === 401) {
          void this.router.navigate(['/login'], { queryParams: { next: '/portal' } });
          return;
        }
        this.failure.set('Your request could not be sent. Please try again.');
        void alertDialog('error', 'Request not sent', this.failure());
      })
      .finally(() => this.submitting.set(false));
  }

  protected async signOut(): Promise<void> {
    if (!(await confirmAction({ title: 'Sign out?', text: 'You will need to sign in again to see your requests.', confirmText: 'Sign out' }))) return;
    await this.auth.logout().then(async (logoutUrl) => {
      if (logoutUrl) {
        window.location.assign(logoutUrl);
        return;
      }
      await this.router.navigateByUrl('/');
      void notify.success('You have been signed out.');
    }).catch(() => void notify.error('Sign out failed. Please try again.'));
  }
}
