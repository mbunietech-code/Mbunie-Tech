import { ChangeDetectionStrategy, Component, computed, inject, signal } from '@angular/core';
import { AdminApi, errorText, type Analytics } from '../admin-api';

interface Bar { label: string; note: string; value: number; }

@Component({
  selector: 'nx-admin-analytics',
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `
    <h1 class="adm-title">Visitors</h1>
    <p class="adm-sub">What people look at on the website. Anonymous: no names or IP addresses.</p>

    <div class="mt-5 flex gap-2" role="group" aria-label="Period">
      @for (d of [7, 30, 90]; track d) {
        <button type="button" class="nx-btn nx-btn--sm" [class.nx-btn--primary]="days() === d" [class.nx-btn--ghost-light]="days() !== d"
                [attr.aria-pressed]="days() === d" (click)="load(d)">{{ d }} days</button>
      }
    </div>
    @if (error()) { <p class="adm-toast adm-toast--error" role="alert">{{ error() }}</p> }

    @if (data(); as a) {
      <dl class="mt-5 grid gap-3 sm:grid-cols-3">
        @for (s of [['Visits', a.visits], ['Page views', a.views], ['Average time per visit', time(a.averageSeconds)]]; track s[0]) {
          <div class="adm-card p-4">
            <dt class="adm-section-title">{{ s[0] }}</dt>
            <dd class="mt-1 text-2xl font-extrabold">{{ s[1] }}</dd>
          </div>
        }
      </dl>
      <div class="mt-5 grid gap-4 lg:grid-cols-2">
        @for (panel of panels(); track panel.title) {
          <section class="adm-card p-4 text-sm">
            <h2 class="adm-section-title">{{ panel.title }}</h2>
            <ul class="mt-3 space-y-3">
              @for (row of panel.rows; track row.label) {
                <li>
                  <div class="flex justify-between gap-3">
                    <span class="min-w-0 break-words font-bold">{{ row.label }}</span>
                    <span class="shrink-0 text-mist-600">{{ row.note }}</span>
                  </div>
                  <div class="mt-1 h-1.5 rounded bg-mist-200" aria-hidden="true">
                    <div class="h-full rounded bg-brand-600" [style.width.%]="(row.value / panel.max) * 100"></div>
                  </div>
                </li>
              } @empty { <li class="text-mist-600">No data yet.</li> }
            </ul>
          </section>
        }
      </div>
    } @else if (!error()) {
      <div class="mt-5 space-y-3" role="status" aria-label="Loading">@for (n of [1, 2, 3]; track n) { <div class="adm-skeleton h-24"></div> }</div>
    }
  `,
})
export class AnalyticsPage {
  private readonly api = inject(AdminApi);
  private readonly countryNames = new Intl.DisplayNames(['en'], { type: 'region' });
  protected readonly data = signal<Analytics | null>(null);
  protected readonly days = signal(30);
  protected readonly error = signal('');

  protected readonly panels = computed(() => {
    const a = this.data();
    if (!a) return [];
    const panel = (title: string, rows: Bar[]) => ({ title, rows, max: Math.max(1, ...rows.map((r) => r.value)) });
    return [
      panel('Most viewed pages', a.pages.map((p) => ({ label: p.path, note: `${p.views} views · ${this.time(p.seconds)}`, value: p.views }))),
      panel('Sections people stay on longest', a.sections.map((s) => ({ label: `${s.section} (${s.path})`, note: this.time(s.seconds), value: s.seconds }))),
      panel('Countries', a.countries.map((c) => ({ label: c.code ? (this.countryNames.of(c.code) ?? c.code) : 'Unknown', note: `${c.visits} visits`, value: c.visits }))),
      panel('Devices', a.devices.map((d) => ({ label: d.device === 'mobile' ? 'Phone' : 'Computer or tablet', note: `${d.visits} visits`, value: d.visits }))),
    ];
  });

  constructor() {
    void this.load(30);
  }

  protected time(seconds: number): string {
    const minutes = Math.floor(seconds / 60);
    return minutes >= 60 ? `${Math.floor(minutes / 60)}h ${minutes % 60}m` : minutes ? `${minutes}m ${seconds % 60}s` : `${seconds}s`;
  }

  protected async load(days: number): Promise<void> {
    this.days.set(days);
    this.error.set('');
    try { this.data.set(await this.api.analytics(days)); }
    catch (error) { this.error.set(errorText(error)); }
  }
}
