import { ChangeDetectionStrategy, Component, computed, input } from '@angular/core';
import { RouterLink } from '@angular/router';
import { RevealDirective } from '../../core/directives/reveal.directive';
import { NxIcon } from '../../shared/components/nx-icon/nx-icon';
import { NxPageHero } from '../../shared/components/page-hero/page-hero';
import { CONTACT_INFO } from '../../data/site.data';
import { CAREERS_PAGE } from '../../data/page-content.data';

type LegalKind = 'privacy' | 'terms' | 'accessibility';

interface LegalSection {
  heading: string;
  body?: string;
  points?: string[];
}

interface LegalCopy {
  title: string;
  intro: string;
  sections: LegalSection[];
}

const COPY: Record<LegalKind, LegalCopy> = {
  privacy: {
    title: 'Privacy Policy',
    intro:
      'How MbunieTech collects, uses and protects information shared through this website and our client engagements.',
    sections: [
      {
        heading: 'Overview',
        body:
          'MbunieTech respects your privacy. This policy explains what information we collect when you visit our website or contact us, why we collect it and the choices available to you. It applies to this website and to enquiries we receive through it.',
      },
      {
        heading: 'Information we collect',
        points: [
          'Details you submit through our contact or project enquiry forms, such as your name, email address, company, phone number and project description.',
          'Application details and CVs you submit through the careers page, and idea descriptions or attachments you submit through the idea page. These are stored privately and used only to review and respond to your submission.',
          'Technical information sent by your browser, such as device type, browser version, referring page and general usage logs, used to keep the site secure and reliable.',
          'Preference data stored locally in your browser, such as your colour-mode choice, so the site remembers your settings.',
        ],
      },
      {
        heading: 'How we use information',
        points: [
          'Respond to enquiries and prepare proposals or responses to your request.',
          'Deliver, support and improve the services we provide under a client agreement.',
          'Maintain the security, availability and performance of our website and systems.',
          'Meet legal, accounting and regulatory obligations that apply to us.',
        ],
      },
      {
        heading: 'Sharing and retention',
        body:
          'We do not sell personal information. We share it only with service providers who help us operate our business under confidentiality obligations, or where required by law or to protect our rights. We keep information only for as long as needed for the purpose it was collected and any legal retention requirements.',
      },
      {
        heading: 'Cookies and local storage',
        body:
          'This website uses browser local storage for essential preferences such as the selected colour mode. If we enable analytics or similar tools, we will describe them here and provide any choices required by applicable law. You can clear stored data through your browser settings at any time.',
      },
      {
        heading: 'Your rights',
        body:
          'Subject to applicable law, including Tanzania’s Personal Data Protection Act, you may request access to the personal information we hold about you, ask us to correct or delete it, or object to certain processing. To make a request, contact us using the email address below.',
      },
      {
        heading: 'Security and contact',
        body:
          'We apply appropriate technical and organisational measures to protect information against loss, misuse and unauthorised access. No method of transmission over the internet is completely secure, so please avoid sending sensitive credentials or confidential material through public forms. For privacy questions, contact us at the email address below.',
      },
    ],
  },
  terms: {
    title: 'Terms of Service',
    intro:
      'The terms that apply when you use the MbunieTech website. Client projects are governed by their own signed agreements.',
    sections: [
      {
        heading: 'Acceptance of these terms',
        body:
          'By accessing or using this website, you agree to these terms. If you do not agree, please do not use the site. We may update these terms from time to time and will publish the current version on this page.',
      },
      {
        heading: 'Use of the website',
        points: [
          'You may use this website for lawful business and informational purposes.',
          'You must not attempt to gain unauthorised access, interfere with the site’s operation, or use automated means to extract content in a way that degrades the service.',
          'You are responsible for the accuracy of information you submit through our forms.',
        ],
      },
      {
        heading: 'Intellectual property',
        body:
          'Unless stated otherwise, the content on this website, including text, graphics, logos, illustrations and software, belongs to MbunieTech or its licensors and is protected by applicable intellectual property laws. You may not copy, modify or distribute it without prior written permission.',
      },
      {
        heading: 'Proposals and client engagements',
        body:
          'Information on this website is provided for general information and does not constitute a binding offer. Services are delivered under a separate written agreement that defines scope, timelines, fees, confidentiality, intellectual property and acceptance criteria.',
      },
      {
        heading: 'Third-party links',
        body:
          'This website may link to third-party sites or services. We do not control and are not responsible for their content, availability or privacy practices. Links do not imply endorsement.',
      },
      {
        heading: 'Limitation of liability',
        body:
          'This website is provided on an “as is” basis. To the fullest extent permitted by law, MbunieTech is not liable for indirect or consequential loss arising from use of the website or reliance on its content.',
      },
      {
        heading: 'Governing law and contact',
        body:
          'These terms are governed by the laws of the United Republic of Tanzania. If you have questions about these terms, contact us using the email address below.',
      },
    ],
  },
  accessibility: {
    title: 'Accessibility Statement',
    intro:
      'Our commitment to making the MbunieTech website usable by as many people as possible, regardless of ability or device.',
    sections: [
      {
        heading: 'Our commitment',
        body:
          'We aim to meet the Web Content Accessibility Guidelines (WCAG) 2.2 Level AA across our public website. Accessibility is treated as part of engineering quality, not an afterthought, and we review it as the site evolves.',
      },
      {
        heading: 'What we do',
        points: [
          'Semantic HTML landmarks, headings and skip-to-content navigation.',
          'Full keyboard navigation with visible focus indicators.',
          'Colour combinations chosen for readable contrast on both dark blue and white colour modes.',
          'Support for prefers-reduced-motion, so people who ask for less motion receive a calm experience.',
          'Responsive layouts that reflow cleanly on mobile, tablet and desktop screens.',
          'Descriptive alternative text for meaningful images and labels for form fields and icon buttons.',
        ],
      },
      {
        heading: 'Known limitations',
        body:
          'Some content or third-party services linked from this site may not be fully under our control, and older documents may not yet meet the same standard. We prioritise fixes based on impact and welcome reports of anything that blocks access.',
      },
      {
        heading: 'Feedback',
        body:
          'If you encounter a barrier on this website or need information in an alternative format, please contact us with the page address and a short description of the issue. We will review it and respond as quickly as we can.',
      },
    ],
  },
};

const LEGAL_LINKS: { kind: LegalKind; label: string; path: string }[] = [
  { kind: 'privacy', label: 'Privacy Policy', path: '/privacy' },
  { kind: 'terms', label: 'Terms of Service', path: '/terms' },
  { kind: 'accessibility', label: 'Accessibility', path: '/accessibility' },
];

@Component({
  selector: 'nx-legal-page',
  imports: [RouterLink, RevealDirective, NxIcon, NxPageHero],
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `
    <nx-page-hero [title]="copy().title" [description]="copy().intro" />

    <section class="bg-white py-10 sm:py-14">
      <div class="nx-container grid gap-10 lg:grid-cols-12 lg:gap-14">
        <aside class="lg:col-span-3">
          <nav aria-label="Legal and company pages" class="lg:sticky lg:top-28">
            <p class="text-xs font-bold uppercase tracking-[0.16em] text-mist-600">Legal & trust</p>
            <ul class="mt-4 space-y-1.5">
              @for (link of legalLinks; track link.path) {
                <li>
                  <a
                    [routerLink]="link.path"
                    class="block rounded-md px-3 py-2 text-sm font-semibold transition-colors duration-200 hover:text-ink-950"
                    [class.bg-brand-50]="kind() === link.kind"
                    [class.text-brand-700]="kind() === link.kind"
                    [class.text-mist-600]="kind() !== link.kind"
                    [attr.aria-current]="kind() === link.kind ? 'page' : null"
                  >
                    {{ link.label }}
                  </a>
                </li>
              }
              @if (careersEnabled) {
                <li>
                  <a
                    routerLink="/careers"
                    class="block rounded-md px-3 py-2 text-sm font-semibold text-mist-600 transition-colors duration-200 hover:text-ink-950"
                  >
                    Careers
                  </a>
                </li>
              }
            </ul>
            <p class="mt-6 px-3 text-xs leading-relaxed text-mist-600">Last updated: December 2026</p>
          </nav>
        </aside>

        <article class="max-w-3xl space-y-8 lg:col-span-9">
          @for (section of copy().sections; track section.heading; let index = $index) {
            <section nxReveal nxRevealDelay="{{ index * 50 }}">
              <h2 class="nx-h3 text-ink-950">{{ section.heading }}</h2>
              @if (section.body) {
                <p class="mt-3 text-[0.95rem] leading-relaxed text-mist-600">{{ section.body }}</p>
              }
              @if (section.points; as points) {
                <ul class="mt-4 space-y-2.5">
                  @for (point of points; track point) {
                    <li class="flex gap-3 text-[0.95rem] leading-relaxed text-mist-600">
                      <span class="mt-1 shrink-0 text-brand-600">
                        <nx-icon name="check" [size]="15" />
                      </span>
                      <span>{{ point }}</span>
                    </li>
                  }
                </ul>
              }
            </section>
          }

          <p class="border-t border-mist-200 pt-6 text-sm leading-relaxed text-mist-600">
            Questions about this page? Email
            <a
              [href]="'mailto:' + contact.email"
              class="font-semibold text-brand-700 underline decoration-brand-300 underline-offset-4 transition-colors hover:text-ink-950"
            >
              {{ contact.email }}
            </a>.
          </p>
        </article>
      </div>
    </section>
  `,
})
export class LegalPage {
  /** Bound from the route's `data.kind`. */
  readonly kind = input<LegalKind>('privacy');

  protected readonly contact = CONTACT_INFO;
  protected readonly legalLinks = LEGAL_LINKS;
  protected readonly careersEnabled = CAREERS_PAGE.enabled;
  protected readonly copy = computed(() => COPY[this.kind()] ?? COPY.privacy);
}
