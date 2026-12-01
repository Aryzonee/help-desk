import { Routes } from '@angular/router';
import { authGuard } from './core/guards/auth.guard';
import { roleGuard } from './core/guards/role.guard';
import { ShellComponent } from './core/layout/shell.component';

export const routes: Routes = [
  { path: 'login', loadComponent: () => import('./features/auth/login/login.component').then((m) => m.LoginComponent) },

  {
    path: '',
    component: ShellComponent,
    canActivate: [authGuard],
    children: [
      {
        path: 'dashboard',
        loadComponent: () => import('./features/dashboard/dashboard.component').then((m) => m.DashboardComponent),
        canActivate: [roleGuard(['admin', 'analyst'])],
      },
      {
        path: 'tickets',
        loadComponent: () => import('./features/tickets/ticket-list/ticket-list.component').then((m) => m.TicketListComponent),
      },
      {
        path: 'tickets/new',
        loadComponent: () => import('./features/tickets/ticket-form/ticket-form.component').then((m) => m.TicketFormComponent),
      },
      {
        path: 'tickets/:id',
        loadComponent: () => import('./features/tickets/ticket-detail/ticket-detail.component').then((m) => m.TicketDetailComponent),
      },
      {
        path: 'tickets/:id/edit',
        loadComponent: () => import('./features/tickets/ticket-form/ticket-form.component').then((m) => m.TicketFormComponent),
        canActivate: [roleGuard(['admin', 'analyst'])],
      },
      {
        path: 'customers',
        loadComponent: () => import('./features/customers/customer-list/customer-list.component').then((m) => m.CustomerListComponent),
        canActivate: [roleGuard(['admin', 'analyst'])],
      },
      {
        path: 'categories',
        loadComponent: () => import('./features/categories/category-list/category-list.component').then((m) => m.CategoryListComponent),
        canActivate: [roleGuard(['admin'])],
      },
      {
        path: 'users',
        loadComponent: () => import('./features/users/user-list/user-list.component').then((m) => m.UserListComponent),
        canActivate: [roleGuard(['admin'])],
      },
      {
        path: 'reports',
        loadComponent: () => import('./features/reports/report-list/report-list.component').then((m) => m.ReportListComponent),
        canActivate: [roleGuard(['admin', 'analyst'])],
      },
      { path: '', pathMatch: 'full', redirectTo: 'dashboard' },
    ],
  },

  { path: '**', redirectTo: '' },
];