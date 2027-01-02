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
        data: { description: 'Who MbunieTech is: our story, values and the team building software from Dar es Salaam for East Africa.' },
        title: PAGE_TITLES['about'],
        loadComponent: () => import('./pages/about/about').then((m) => m.AboutPage),
      },
      {
        path: 'services',
        data: { description: 'Web, mobile, UI/UX, cloud, data and IT consultancy services from MbunieTech in Tanzania.' },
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
        data: { description: 'Software products built and run by MbunieTech.' },
        title: PAGE_TITLES['products'],
        loadComponent: () => import('./pages/products/products').then((m) => m.ProductsPage),
      },
      // The portfolio was merged into Products; old links keep working.
      { path: 'projects', redirectTo: 'products', pathMatch: 'full' },
      { path: 'projects/:slug', redirectTo: '/products' },
      {
        path: 'ideas',
        data: { description: 'Share a product idea or a problem you want solved with the MbunieTech team.' },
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
        path: 'forgot-password',
        title: `Forgot password | ${BRAND.name}`,
        data: { noindex: true },
        loadComponent: () => import('./pages/auth/forgot/forgot').then((m) => m.ForgotPasswordPage),
      },
      {
        path: 'reset-password/:token',
        title: `New password | ${BRAND.name}`,
        data: { noindex: true },
        loadComponent: () => import('./pages/auth/reset/reset').then((m) => m.ResetPasswordPage),
      },
      {
        path: 'industries',
        title: `Industries | ${BRAND.name}`,
        data: { description: 'Software for education, health, retail and finance organisations in East Africa.' },
        loadComponent: () => import('./pages/industries/industries').then((m) => m.IndustriesPage),
      },
      {
        path: 'industries/:slug',
        title: `Industry | ${BRAND.name}`,
        loadComponent: () => import('./pages/industries/industry-detail').then((m) => m.IndustryDetailPage),
      },
      {
        path: 'blog',
        title: `Insights | ${BRAND.name}`,
        data: { description: 'Articles from the MbunieTech team.' },
        loadComponent: () => import('./pages/blog/blog').then((m) => m.BlogPage),
      },
      {
        path: 'blog/:slug',
        title: `Article | ${BRAND.name}`,
        loadComponent: () => import('./pages/blog/post').then((m) => m.PostPage),
      },
      {
        path: 'estimate',
        title: `Project estimate | ${BRAND.name}`,
        data: { description: 'Choose your project type and features and send them to MbunieTech for a price.' },
        loadComponent: () => import('./pages/estimate/estimate').then((m) => m.EstimatePage),
      },
      {
        path: 'book',
        title: `Book a consultation | ${BRAND.name}`,
        data: { description: 'Choose a day and time for a consultation with MbunieTech about your web, mobile, cloud or data project.' },
        loadComponent: () => import('./pages/booking/booking').then((m) => m.BookingPage),
      },
      {
        path: 'portal',
        title: `Client portal | ${BRAND.name}`,
        loadComponent: () => import('./pages/portal/portal').then((m) => m.ClientPortalPage),
      },
      {
        path: 'contact',
        data: { description: 'Talk to MbunieTech about your project: email, phone, map and consultation booking.' },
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
