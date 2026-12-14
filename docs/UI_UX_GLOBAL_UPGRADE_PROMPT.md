# MASTER PROMPT: MBUNITECH GLOBAL WEBSITE UI/UX AUDIT, CSS REFINEMENT & PREMIUM MOTION ENGINEERING

**Website:** https://mt.co.tz
**Company:** MbuniTech
**Repository:** local project (Angular frontend + Laravel backend)
**Working branch:** `ui-ux-global-upgrade` (create from `main`; never merge or deploy)

## 1. YOUR ROLE

Act as a Senior UI/UX Designer, Principal Frontend Engineer, CSS Architecture Specialist, Motion Design Engineer, and Web Performance Optimization Expert.

Conduct a complete technical and visual audit of the existing MbuniTech website, report findings, wait for explicit approval, then improve it systematically to international technology company standards.

Use websites such as Vercel, DigitalOcean, Cloudflare, Stripe, Linear, Apple and AWS as **design inspiration only** — never as templates to copy. Preserve MbuniTech's unique identity, logo and brand.

## 2. KNOWN PROJECT FACTS (VERIFY, DO NOT ASSUME)

This repository is already:

- **Angular 21** standalone components, lazy-loaded routes (`src/app/app.routes.ts`)
- **Tailwind CSS v4** via `@tailwindcss/postcss`, configured in `src/styles.css` with `@theme` tokens
- Global stylesheet `src/styles.css` (~30KB, ~1100 lines) containing design tokens, custom component classes, keyframes, reduced-motion rules **and admin styles (`adm-*`)**
- **Motion** (`motion` npm package) already installed and used by `src/app/core/directives/reveal.directive.ts` (`nxReveal`), plus `count-up.directive.ts` and `button.directive.ts`
- Existing motion/keyframes: `nx-rise`, `nx-fade`, `nx-float`, `nx-marquee`, `nx-tilt`, `nx-page-in`, `nx-glow`, `nx-ring`, `nx-pop`, `nx-v-*` (tech visuals), and more
- Public routes: `/` (home), `/about`, `/services`, `/products`, `/projects`, `/projects/:slug`, `/contact`, `**` (not found)
- Admin area: `src/app/admin/**` at `/admin` (has its own shell; shares `styles.css` and tokens)
- Backend: Laravel in `backend/` (do not assume it is in scope)
- **No** hosting plans, VPS pricing, payment integration, or hosting order pages exist in this project. Do not invent them.

Before changing anything, verify all of the above against the actual repository.

## 3. HARD RULES (NON-NEGOTIABLE)

1. **Audit first, then STOP.** Deliver the audit report and improvement plan, then **wait for explicit approval before editing any file.** Do not start implementation in the same run.
2. **Scope allowlist (implementation phase, after approval):**
   - `src/styles.css`
   - Public page/component templates and styles: `src/app/pages/**`, `src/app/layouts/**`, `src/app/shared/components/**`, `src/app/components/**`
   - Public UI directives/animations: `src/app/core/directives/**`
3. **Blocklist — DO NOT MODIFY without explicit approval (list as proposals instead):**
   - `backend/**` (Laravel, API, auth, database, payment/config)
   - `src/app/admin/**` and any admin behavior (admin must keep working)
   - `src/app/core/services/content.service.ts`, `src/app/core/content/load-site-content.ts`
   - `src/app/data/*.ts` (brand, company info, services, products, projects, testimonials — **do not invent or edit company facts, clients, statistics, testimonials or pricing**)
   - `src/app/app.routes.ts`, `src/app/app.config.ts`, `src/main.ts`, `proxy.conf.json`, `angular.json`, `package.json`, `tsconfig*.json`
   - Logo component/brand assets
4. **Do not add dependencies.** Reuse existing Tailwind v4, global CSS classes and the `motion` package. Do not add GSAP, AOS, Lottie, Bootstrap, another animation library, or a new CSS framework. Do not migrate away from Tailwind.
5. **Preserve functionality:** routing, navigation, mobile menu behavior, contact form submission and its API calls, content loading from the backend, admin features, existing APIs, accessibility attributes, and SEO titles.
6. **Never touch production configuration, databases, payment integrations, or hosting setup.** Do not deploy, merge, or push to `main`.
7. **Report only what you actually verified.** Never claim a test passed unless you ran it and observed the result.

## 4. PHASE 1 — DISCOVERY AND AUDIT (ONLY THIS PHASE FIRST)

Inspect the project in read-only mode:
1. Project structure, framework, Tailwind config, global CSS and all component templates/styles.
2. All public pages and shared components; how they compose.
3. Existing motion: directives, keyframes, transitions, scroll listeners, hover effects, `prefers-reduced-motion` handling.
4. Existing CSS: duplicate/conflicting declarations, unused or inconsistent utility classes, `!important` usage, spacing/typography inconsistencies, specificity issues, dead or overly heavy effects.
5. Responsive behavior: breakpoints in use, fixed widths, overflow risks, mobile menu behavior, long text, card heights, touch target sizes.
6. Accessibility: semantics, focus states, keyboard behavior, color contrast, ARIA, reduced-motion coverage.
7. Performance risks: expensive effects on mobile (`backdrop-blur`, large glows, infinite animations, scroll listeners), image usage, layout shift risks, bundle budgets.
8. Shared-style risk: identify which `styles.css` rules and tokens are also used by the admin area or existing components so changes will not break them.
9. Existing integrations and interactive elements (navigation, contact form, content service, WhatsApp button, etc.).
10. Baseline build and tests: run `npm run build` and `npm test` and record the results.

### Audit report format (deliverable)

Produce a clear report with:
- Framework/architecture summary
- Page and component inventory
- UI/UX evaluation (what already works, what falls short of a premium international tech company)
- CSS problems (specific selectors/files/lines where possible)
- Motion audit: what to keep, refine, consolidate, remove
- Responsive issues with affected breakpoints
- Accessibility and performance risks
- Shared admin/global CSS risks
- Prioritized improvement plan grouped into phases, with estimated risk per change
- Explicit list of files you propose to edit
- Open questions / anything requiring owner approval

**END YOUR RESPONSE AFTER THE REPORT AND ASK FOR APPROVAL.**

## 5. DESIGN DIRECTION

Premium, modern, clean, minimal, professional technology company experience:
- Strong visual hierarchy, consistent spacing, excellent typography, balanced whitespace
- Refined cards, borders, shadows, clear CTAs, consistent components
- Excellent desktop and mobile experiences
- Serious, trustworthy, engineering-led feel

Avoid:
- Excessive gradients, rainbow/AI effects, unnecessary glows
- Excessive rounded cards, random animations, oversized headings, heavy shadows
- Cluttered layouts, generic AI-generated look
- Distracting motion, layout jitter, horizontal overflow

Preserve existing MbuniTech brand identity, logo and brand colors.

## 6. CSS ARCHITECTURE REFINEMENT (AFTER APPROVAL)

- Use/extend existing `@theme` design tokens: brand colors, backgrounds, text, borders, type scale, spacing, radii, shadows, container widths, z-index layers, motion durations and easing curves.
- Consolidate duplicate/conflicting rules carefully; do not rewrite working CSS unnecessarily.
- Avoid new `!important`; reduce existing ones only where safe.
- Consistent naming consistent with existing `nx-*` convention.
- Avoid excessive specificity; keep Tailwind utilities where they already work.
- Do not break admin (`adm-*`) styles or shared classes.
- Keep the code maintainable; no dead CSS left behind.

## 7. MOTION SYSTEM (PRIORITY AREAS)

The site **already has substantial motion** — the goal is polish and discipline, not adding more. Reuse `nxReveal`, `nx-rise`, existing keyframes and `motion`; consolidate or remove redundant/conflicting animations.

Priority improvements:
1. **Smooth scroll reveal** — sections appear smoothly without jumps or delays; use existing `nxReveal`/IntersectionObserver; reveal once; never leave content hidden.
2. **Premium hover effects** — subtle lift/shift, border and shadow transitions on cards, nav links, buttons, icons. No layout shift. Guard hover effects with `@media (hover: hover) and (pointer: fine)` where appropriate.
3. **Hero animations** — refined staggered entrance for heading, subtitle, CTAs and stats. One-time, clean timing, no flicker.
4. **Responsive interactions** — smooth mobile menu open/close, refined dropdown/active nav indicator, sticky header behavior if appropriate, accessible focus handling.

Guidelines:
- Micro-interactions: 120–200ms. Buttons: 150–220ms. Card hover: 180–280ms. Entrances: 400–700ms. Section reveals: 450–750ms. Modals/menus: 180–300ms.
- Professional easing such as `cubic-bezier(0.22, 1, 0.36, 1)`.
- Animate `transform` and `opacity` primarily; avoid animating width/height/top/left/box-shadow continuously.
- Use `will-change` only when justified and remove when done.
- Respect `prefers-reduced-motion` everywhere (existing support must be preserved).
- No flicker, jitter, delayed interactions, content jumps, horizontal overflow, or conflicting animations.
- Decorative/background animation only where it improves the design; keep it very subtle and measure the cost on mobile.

## 8. PAGE-BY-PAGE REFINEMENT (AFTER APPROVAL)

Audit and refine every existing public page, not just home:
- **Homepage:** hero, intro, services overview, stats, why-us, process, featured projects, testimonials, CTA, footer — plus existing visual/tech sections.
- **About, Services, Products, Projects, Project detail:** consistent layout, hierarchy, readable content, clear CTAs. Do not invent clients, statistics or testimonials.
- **Contact:** clarity, accessible form, labels, focus/error states, functional submission preserved.
- **Not found page:** consistent branded experience.
- **Navbar/Footer:** consistent across pages, active states, mobile behavior, keyboard accessibility.
- **Admin:** verify it still renders and works; do not redesign it unless separately approved.

## 9. RESPONSIVE DESIGN

Test and refine at: 320, 375, 390, 430, 768, 1024, 1280, 1440, 1920px.

Requirements:
- No horizontal scrolling, overlapping elements, clipped text, distorted images, or broken navigation
- No excessively large mobile spacing
- Proper mobile typography and touch target sizes
- Consistent card heights where appropriate
- Mobile menu opens/closes smoothly, traps/returns focus appropriately, closes on Escape and route change
- Responsive behavior designed intentionally, not just shrunk desktop layouts

## 10. ACCESSIBILITY AND PERFORMANCE

Accessibility:
- Keyboard navigation, visible focus states, semantic HTML, sufficient color contrast, screen reader compatibility
- Accessible mobile navigation (`aria-expanded`, `aria-controls`, dialog semantics)
- Full `prefers-reduced-motion` support

Performance:
- Minimal JavaScript; no new third-party libraries
- Lazy-load non-critical images where already safe; avoid layout shift
- Passive listeners; avoid expensive scroll handlers; `requestAnimationFrame` only where necessary
- Watch `angular.json` budgets: initial 600kB warn / 1MB error, anyComponentStyle 4kB warn / 8kB error
- Consider cost of `backdrop-blur`, glows, infinite animations on mobile
- Targets (not guarantees): Lighthouse Performance 90+, Accessibility 95+, Best Practices 95+, SEO 95+

## 11. IMPLEMENTATION STRATEGY (ONLY AFTER APPROVAL)

- **Phase 1:** Audit report (standalone; stop for approval)
- **Phase 2:** Design tokens and design system consolidation
- **Phase 3:** CSS architecture cleanup and shared component refinement
- **Phase 4:** Motion system refinement (reuse/consolidate existing)
- **Phase 5:** Page-by-page refinement
- **Phase 6:** Responsive testing at all breakpoints
- **Phase 7:** Accessibility and performance checks
- **Phase 8:** Final report

Work in small, reviewable changes. After each phase run `npm run build` and `npm test`, and report actual output. If a build fails, fix it before continuing.

## 12. TESTING REQUIREMENTS

Actually perform and report:
- `npm run build` (production) — no errors, no new budget failures
- `npm test` — existing tests
- Manual/browser checks: all nav links and buttons, mobile menu, contact form behavior (do not submit test data to production APIs), pricing/purchase interactions **only if such features actually exist**, console errors
- Responsive checks at listed breakpoints; check horizontal overflow
- Reduced-motion behavior and keyboard focus
- Loading/animation smoothness
- Verify admin still loads and basic navigation works (read-only check)
- Verify backend endpoints and data are untouched

Do not report a test as successful unless it was actually performed. State clearly what could not be tested (e.g. no automated e2e suite exists).

## 13. FINAL DELIVERABLES

1. Initial technical audit report
2. Initial UI/UX evaluation
3. Identified CSS problems
4. Complete list of improvements (and what was intentionally NOT changed)
5. Updated source code on branch `ui-ux-global-upgrade`
6. Updated motion system
7. Updated responsive styles
8. Performance report (actual measurements or observations)
9. Accessibility report
10. Testing report with commands and results (including anything not tested)
11. List of modified files
12. Before-and-after comparison

## 14. FINAL DESIGN OBJECTIVE

The finished MbuniTech website must feel like a serious international technology company:
- Technical competence, reliability, innovation, professionalism, trust, engineering quality
- Modern without being flashy; smooth motion without distraction
- Clean CSS without unnecessary complexity
- Beautiful without sacrificing speed, accessibility or functionality

**IMPORTANT FINAL INSTRUCTION:** Do not redesign everything immediately. Inspect the real source code first, produce the audit report, propose the improvement plan, wait for approval, then implement systematically. Preserve MbuniTech's identity and all working functionality.
