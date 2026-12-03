import { HttpErrorResponse, type HttpInterceptorFn } from '@angular/common/http';
import { Injectable, inject, signal } from '@angular/core';
import { Router, type CanActivateFn } from '@angular/router';
import { catchError, throwError } from 'rxjs';
import { AdminApi, type Data, type User } from './admin-api';

/** Who is signed in. The server owns the truth; this only mirrors it. */
@Injectable({ providedIn: 'root' })
export class Session {
  readonly user = signal<User | null>(null);
  /** Unpublished edits by section, so moving around the dashboard loses nothing. */
  readonly drafts = new Map<string, Data>();
  can(permission: string): boolean {
    return this.user()?.permissions.includes(permission) ?? false;
  }
}

export const signedIn: CanActivateFn = async (_route, state) => {
  const session = inject(Session);
  const api = inject(AdminApi);
  const router = inject(Router);
  if (session.user()) return true;
  try {
    session.user.set((await api.me()).user);
    return true;
  } catch {
    return router.createUrlTree(['/admin/login'], { queryParams: { next: state.url } });
  }
};

/** A 401 anywhere means the session ended: return to the sign-in screen. */
export const expiredSession: HttpInterceptorFn = (request, next) => {
  const session = inject(Session);
  const router = inject(Router);
  return next(request).pipe(
    catchError((error: unknown) => {
      if (error instanceof HttpErrorResponse && error.status === 401 && !/\/(me|login)$/.test(request.url)) {
        session.user.set(null);
        void router.navigate(['/admin/login']);
      }
      return throwError(() => error);
    }),
  );
};
