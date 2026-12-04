import { Routes } from '@angular/router';
import { authGuard } from './services/auth/auth-guard';
import { roleGuard } from './services/auth/role-guard';
import { ShellComponent } from './components/shell/shell';

export const routes: Routes = [
  { path: 'login', loadComponent: () => import('./modules/login/login').then((m) => m.LoginComponent) },

  {
    path: '',
    component: ShellComponent,
    canActivate: [authGuard],
    children: [
      {
        path: 'dashboard',
        loadComponent: () => import('./modules/dashboard/dashboard').then((m) => m.DashboardComponent),
        canActivate: [roleGuard(['admin', 'analyst'])],
      },
      {
        path: 'tickets',
        loadComponent: () => import('./modules/ticket-list/ticket-list').then((m) => m.TicketListComponent),
      },
      {
        path: 'tickets/new',
        loadComponent: () => import('./modules/ticket-form/ticket-form').then((m) => m.TicketFormComponent),
      },
      {
        path: 'tickets/:id',
        loadComponent: () => import('./modules/ticket-detail/ticket-detail').then((m) => m.TicketDetailComponent),
      },
      {
        path: 'tickets/:id/edit',
        loadComponent: () => import('./modules/ticket-form/ticket-form').then((m) => m.TicketFormComponent),
        canActivate: [roleGuard(['admin', 'analyst'])],
      },
      {
        path: 'customers',
        loadComponent: () => import('./modules/customer-list/customer-list').then((m) => m.CustomerListComponent),
        canActivate: [roleGuard(['admin', 'analyst'])],
      },
      {
        path: 'categories',
        loadComponent: () => import('./modules/category-list/category-list').then((m) => m.CategoryListComponent),
        canActivate: [roleGuard(['admin'])],
      },
      {
        path: 'users',
        loadComponent: () => import('./modules/user-list/user-list').then((m) => m.UserListComponent),
        canActivate: [roleGuard(['admin'])],
      },
      {
        path: 'reports',
        loadComponent: () => import('./modules/report-list/report-list').then((m) => m.ReportListComponent),
        canActivate: [roleGuard(['admin', 'analyst'])],
      },
      { path: '', pathMatch: 'full', redirectTo: 'dashboard' },
    ],
  },

  { path: '**', redirectTo: '' },
];