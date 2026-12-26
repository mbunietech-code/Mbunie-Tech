import { Routes } from '@angular/router';
import { MainLayout } from './layouts/main-layout/main-layout';
import { BRAND, PAGE_TITLES } from './data/site.data';

/**
 * All page routes are lazy-loaded so each page arrives as its own chunk.
 * The shell (navbar + footer) is eager to avoid a flash of unstyled chrome.
 */
export const routes: Routes = [
  // The dashboard has its own shell, so it sits outside the public layout.
  { path: 'admin', loadChildren: () => import('./admin/admin.routes').then((m) => m.ADMIN_ROUTES) },
  {
    path: 'auth/sso',
    title: `Signing in | ${BRAND.name}`,
    loadComponent: () => import('./pages/auth/sso/sso').then((m) => m.SsoCallbackPage),
  },
  {
    path: '',
    component: MainLayout,
    children: [
      {
        path: '',
        title: PAGE_TITLES['home'],
        loadComponent: () => import('./pages/home/home').then((m) => m.HomePage),
      },
      {
        path: 'about',
        title: PAGE_TITLES['about'],
        loadComponent: () => import('./pages/about/about').then((m) => m.AboutPage),
      },
      {
        path: 'services',
        title: PAGE_TITLES['services'],
        loadComponent: () => import('./pages/services/services').then((m) => m.ServicesPage),
      },
      {
        path: 'services/:slug',
        title: `Service | ${BRAND.name}`,
        loadComponent: () =>
          import('./pages/services/service-detail/service-detail').then((m) => m.ServiceDetailPage),
      },
      {
        path: 'products',
        title: PAGE_TITLES['products'],
        loadComponent: () => import('./pages/products/products').then((m) => m.ProductsPage),
      },
      {
        path: 'projects',
        title: PAGE_TITLES['projects'],
        loadComponent: () => import('./pages/projects/projects').then((m) => m.ProjectsPage),
      },
      {
        path: 'projects/:slug',
        title: `Project case study | ${BRAND.name}`,
        loadComponent: () =>
          import('./pages/projects/project-detail/project-detail').then((m) => m.ProjectDetailPage),
      },
      {
        path: 'careers',
        title: `Careers | ${BRAND.name}`,
        loadComponent: () => import('./pages/careers/careers').then((m) => m.CareersPage),
      },
      {
        path: 'ideas',
        title: `Share an idea | ${BRAND.name}`,
        loadComponent: () => import('./pages/ideas/ideas').then((m) => m.IdeasPage),
      },
      {
        path: 'privacy',
        title: `Privacy Policy | ${BRAND.name}`,
        data: { kind: 'privacy' },
        loadComponent: () => import('./pages/legal/legal').then((m) => m.LegalPage),
      },
      {
        path: 'terms',
        title: `Terms of Service | ${BRAND.name}`,
        data: { kind: 'terms' },
        loadComponent: () => import('./pages/legal/legal').then((m) => m.LegalPage),
      },
      {
        path: 'accessibility',
        title: `Accessibility | ${BRAND.name}`,
        data: { kind: 'accessibility' },
        loadComponent: () => import('./pages/legal/legal').then((m) => m.LegalPage),
      },
      {
        path: 'login',
        title: `Sign in | ${BRAND.name}`,
        loadComponent: () => import('./pages/auth/login/login').then((m) => m.LoginPage),
      },
      {
        path: 'register',
        title: `Create account | ${BRAND.name}`,
        loadComponent: () => import('./pages/auth/register/register').then((m) => m.RegisterPage),
      },
      {
        path: 'portal',
        title: `Client portal | ${BRAND.name}`,
        loadComponent: () => import('./pages/portal/portal').then((m) => m.ClientPortalPage),
      },
      {
        path: 'contact',
        title: PAGE_TITLES['contact'],
        loadComponent: () => import('./pages/contact/contact').then((m) => m.ContactPage),
      },
      {
        path: '**',
        title: `Page not found | ${BRAND.name}`,
        loadComponent: () => import('./pages/not-found/not-found').then((m) => m.NotFoundPage),
      },
    ],
  },
];
