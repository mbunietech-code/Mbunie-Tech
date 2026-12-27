import { provideHttpClient, withInterceptors, withXsrfConfiguration } from '@angular/common/http';
import type { Routes } from '@angular/router';
import { AdminApi } from './admin-api';
import { expiredSession, signedIn } from './session';

/** The dashboard is a separate lazy bundle: public visitors never download it. */
export const ADMIN_ROUTES: Routes = [
  {
    path: '',
    providers: [
      provideHttpClient(
        withXsrfConfiguration({ cookieName: 'XSRF-TOKEN', headerName: 'X-XSRF-TOKEN' }),
        withInterceptors([expiredSession]),
      ),
      AdminApi,
    ],
    children: [
      { path: 'login', title: 'Sign in | Admin', loadComponent: () => import('./pages/login').then((m) => m.LoginPage) },
      { path: 'sso', title: 'Signing in | Admin', loadComponent: () => import('./pages/sso').then((m) => m.AdminSsoPage) },
      {
        path: '',
        canActivate: [signedIn],
        loadComponent: () => import('./admin-layout').then((m) => m.AdminLayout),
        children: [
          { path: '', title: 'Dashboard | Admin', loadComponent: () => import('./pages/overview').then((m) => m.OverviewPage) },
          { path: 'content/:key', title: 'Edit content | Admin', loadComponent: () => import('./pages/content').then((m) => m.ContentPage) },
          { path: 'messages', title: 'Messages | Admin', loadComponent: () => import('./pages/messages').then((m) => m.MessagesPage) },
          { path: 'requests', title: 'Service requests | Admin', loadComponent: () => import('./pages/requests').then((m) => m.ServiceRequestsPage) },
          { path: 'bookings', title: 'Bookings | Admin', loadComponent: () => import('./pages/bookings').then((m) => m.BookingsPage) },
          { path: 'ideas', title: 'Ideas | Admin', loadComponent: () => import('./pages/ideas').then((m) => m.IdeasPage) },
          { path: 'files', title: 'File sharing | Admin', loadComponent: () => import('./pages/files').then((m) => m.FilesPage) },
          { path: 'users', title: 'Users | Admin', loadComponent: () => import('./pages/users').then((m) => m.UsersPage) },
          { path: 'clients', title: 'Clients | Admin', loadComponent: () => import('./pages/clients').then((m) => m.ClientsPage) },
          { path: 'analytics', title: 'Visitors | Admin', loadComponent: () => import('./pages/analytics').then((m) => m.AnalyticsPage) },
          { path: 'instagram', title: 'Instagram | Admin', loadComponent: () => import('./pages/instagram').then((m) => m.InstagramPage) },
          { path: 'account', title: 'My account | Admin', loadComponent: () => import('./pages/account').then((m) => m.AccountPage) },
          { path: '**', redirectTo: '' },
        ],
      },
    ],
  },
];
