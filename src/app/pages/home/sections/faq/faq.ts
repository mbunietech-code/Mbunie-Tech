import { ChangeDetectionStrategy, Component } from '@angular/core';
import { RouterLink } from '@angular/router';
import { RevealDirective } from '../../../../core/directives/reveal.directive';
import { NxIcon } from '../../../../shared/components/nx-icon/nx-icon';

interface FaqItem {
  question: string;
  answer: string;
}

/** Common buyer questions, answered with the same facts used across the site. */
@Component({
  selector: 'nx-home-faq',
  imports: [RouterLink, RevealDirective, NxIcon],
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `
    <section class="bg-mist-50 py-10 sm:py-14" aria-labelledby="faq-heading">
      <div class="nx-container grid gap-10 lg:grid-cols-12 lg:gap-16">
        <div class="lg:col-span-4" nxReveal>
          <p class="nx-eyebrow nx-eyebrow--light">FAQ</p>
          <h2 id="faq-heading" class="nx-h2 mt-4 text-ink-950">Questions clients ask before we start</h2>
          <p class="mt-4 leading-relaxed text-mist-600">
            Something not covered here?
            <a
              routerLink="/contact"
              class="font-semibold text-brand-700 underline decoration-brand-300 underline-offset-4 transition-colors hover:text-ink-950"
            >
              Talk to our team
            </a>.
          </p>
        </div>

        <div class="space-y-3 lg:col-span-8">
          @for (item of items; track item.question; let index = $index) {
            <details
              class="nx-faq-item rounded-lg border border-mist-200 bg-white transition-colors duration-300 hover:border-brand-400/70 open:border-brand-400/70"
              nxReveal
              nxRevealDelay="{{ index * 60 }}"
            >
              <summary
                class="flex cursor-pointer list-none items-center justify-between gap-4 px-5 py-5 text-left font-display text-[1.02rem] font-semibold leading-snug text-ink-950 sm:px-6"
              >
                {{ item.question }}
                <span class="nx-faq-plus flex h-8 w-8 shrink-0 items-center justify-center rounded-full border border-mist-200 text-brand-700 transition-transform duration-300">
                  <nx-icon name="plus" [size]="16" />
                </span>
              </summary>
              <p class="px-5 pb-5 text-[0.95rem] leading-relaxed text-mist-600 sm:px-6">
                {{ item.answer }}
              </p>
            </details>
          }
        </div>
      </div>
    </section>
  `,
})
export class FaqSection {
  protected readonly items: FaqItem[] = [
    {
      question: 'How does a project usually start?',
      answer:
        'Every engagement starts with discovery: we map your users, constraints and commercial goals, then agree on what success looks like. From there we share a scoped plan with milestones, a technical approach and a risk register before build begins.',
    },
    {
      question: 'How long does a typical project take?',
      answer:
        'Timelines depend on scope and are agreed before kickoff. We work in small, deployable slices with weekly demos, so you see working software early and can steer priorities as the product takes shape.',
    },
    {
      question: 'Can you work with our existing team and codebase?',
      answer:
        'Yes. We join existing repositories, pipelines and design systems, and we can work alongside in-house engineers through pairing, code reviews and documentation so your team can own the result at handover.',
    },
    {
      question: 'Which technologies do you use?',
      answer:
        'We choose the stack for fit, not hype. Our teams work across Angular, TypeScript, Node.js, mobile frameworks, PostgreSQL, cloud platforms and infrastructure as code, and we explain every major technical decision in plain language.',
    },
    {
      question: 'What happens after launch?',
      answer:
        'Launch is not the end of the engagement. We hand over runbooks and documentation, monitor releases with observability dashboards, and offer managed support and iteration so the product keeps improving after go-live.',
    },
    {
      question: 'Where are you based, and do you work remotely?',
      answer:
        'We are based in Dar es Salaam, Tanzania, and deliver for clients across East Africa and internationally. Discovery, design and delivery run effectively both on-site and remotely, with clear communication rhythms agreed upfront.',
    },
  ];
}
