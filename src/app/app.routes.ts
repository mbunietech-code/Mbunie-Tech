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
