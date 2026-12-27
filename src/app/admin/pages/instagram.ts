import { DatePipe, DecimalPipe } from '@angular/common';
import { ChangeDetectionStrategy, Component, inject, signal } from '@angular/core';
import { AdminApi, errorText, type InstagramState } from '../admin-api';

@Component({
  selector: 'nx-admin-instagram',
  imports: [DatePipe, DecimalPipe],
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `
    <div class="flex flex-wrap items-end justify-between gap-3">
      <div>
        <h1 class="adm-title">Instagram</h1>
        <p class="adm-sub">Followers, following and latest posts. Updated every hour.</p>
      </div>
      <div class="flex gap-2">
        <a class="nx-btn nx-btn--sm nx-btn--ghost-light" href="https://www.instagram.com/mbunietech/" target="_blank" rel="noopener noreferrer">Open page</a>
        @if (state()?.connected) {
          <button type="button" class="nx-btn nx-btn--sm nx-btn--primary" [disabled]="busy()" (click)="load(true)">{{ busy() ? 'Refreshing…' : 'Refresh now' }}</button>
        }
      </div>
    </div>

    @if (failure() || state()?.error; as message) { <p class="adm-toast adm-toast--error" role="alert">{{ message }}</p> }

    @if (state(); as s) {
      @if (!s.connected) {
        <div class="adm-card mt-5 p-6">
          <h2 class="font-bold">Not connected yet</h2>
          <p class="mt-2 text-sm text-mist-700">Switch the Instagram account to a Business or Creator account, create an access token in Meta for Developers, then add it as INSTAGRAM_ACCESS_TOKEN in the server settings.</p>
        </div>
      } @else if (s.data; as d) {
        <dl class="mt-5 grid gap-3 sm:grid-cols-3">
          <div class="adm-card p-4"><dt class="text-xs font-bold uppercase tracking-wider text-mist-600">Followers</dt><dd class="mt-1 text-3xl font-extrabold">{{ d.followers | number }}</dd></div>
          <div class="adm-card p-4"><dt class="text-xs font-bold uppercase tracking-wider text-mist-600">Following</dt><dd class="mt-1 text-3xl font-extrabold">{{ d.following | number }}</dd></div>
          <div class="adm-card p-4"><dt class="text-xs font-bold uppercase tracking-wider text-mist-600">Posts</dt><dd class="mt-1 text-3xl font-extrabold">{{ d.posts | number }}</dd></div>
        </dl>
        <p class="mt-2 text-xs text-mist-600">&#64;{{ d.username }} · last read {{ d.syncedAt | date: 'd MMM y, HH:mm' }}</p>
        <h2 class="mt-6 font-bold">Latest posts</h2>
        <ul class="mt-2 space-y-2">
          @for (post of d.recent; track post.id) {
            <li class="adm-card flex flex-wrap items-center justify-between gap-3 p-4">
              <div class="min-w-0 flex-1">
                <p class="break-words text-sm">{{ post.caption || 'No caption' }}</p>
                <p class="mt-1 text-xs text-mist-600">{{ post.postedAt | date: 'd MMM y, HH:mm' }} · {{ post.likes | number }} likes · {{ post.comments | number }} comments</p>
              </div>
              @if (post.url) { <a class="text-sm font-bold text-brand-700 hover:underline" [href]="post.url" target="_blank" rel="noopener noreferrer">View</a> }
            </li>
          } @empty { <li class="adm-card p-8 text-center text-mist-600">No posts yet.</li> }
        </ul>
      }
    } @else if (!failure()) {
      <div class="mt-5 space-y-3" role="status" aria-label="Loading">@for (n of [1, 2, 3]; track n) { <div class="adm-skeleton h-[4.5rem]"></div> }</div>
    }
  `,
})
export class InstagramPage {
  private readonly api = inject(AdminApi);
  protected readonly state = signal<InstagramState | null>(null);
  protected readonly failure = signal('');
  protected readonly busy = signal(false);

  constructor() { void this.load(false); }

  protected async load(refresh: boolean): Promise<void> {
    this.busy.set(true);
    try {
      this.state.set(await (refresh ? this.api.refreshInstagram() : this.api.instagram()));
      this.failure.set('');
    } catch (error) { this.failure.set(errorText(error)); }
    finally { this.busy.set(false); }
  }
}
