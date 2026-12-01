import { BreakpointObserver } from '@angular/cdk/layout';
import { Component, inject, OnInit } from '@angular/core';
import { toSignal } from '@angular/core/rxjs-interop';
import { map } from 'rxjs';
import { Router, RouterLink, RouterLinkActive, RouterOutlet } from '@angular/router';
import { AuthService } from '../services/auth.service';
import { MaterialModule } from '../../shared/material.module';

interface NavItem {
  label: string;
  icon: string;
  route: string;
  roles: string[];
}

/**
 * Shell autenticado: sidenav + toolbar + conteúdo.
 */
@Component({
  selector: 'app-shell',
  standalone: true,
  imports: [MaterialModule, RouterOutlet, RouterLink, RouterLinkActive],
  template: `
    <mat-sidenav-container class="shell">
      <!-- celular: menu fechado, abre por cima pelo botão ☰ e fecha ao navegar -->
      <mat-sidenav #sidenav [mode]="isMobile() ? 'over' : 'side'" [opened]="!isMobile()" class="sidenav">
        <div class="brand">
          <mat-icon>support_agent</mat-icon>
          <span>Help Desk</span>
        </div>

        <mat-nav-list>
          @for (item of visibleNav(); track item.route) {
            <a
              mat-list-item
              [routerLink]="[item.route]"
              routerLinkActive="active-link"
              [routerLinkActiveOptions]="{ exact: false }"
              (click)="isMobile() && sidenav.close()"
            >
              <mat-icon matListItemIcon>{{ item.icon }}</mat-icon>
              <span>{{ item.label }}</span>
            </a>
          }
        </mat-nav-list>
      </mat-sidenav>

      <mat-sidenav-content class="content">
        <mat-toolbar color="primary">
          <button mat-icon-button (click)="sidenav.toggle()">
            <mat-icon>menu</mat-icon>
          </button>
          <span class="spacer"></span>
          <span class="user-info">
            <mat-icon>account_circle</mat-icon>
            <span>{{ auth.currentUser()?.name }}</span>
            <span class="role-badge">{{ auth.currentUser()?.role_label }}</span>
          </span>
          <button mat-icon-button (click)="logout()" matTooltip="Sair">
            <mat-icon>logout</mat-icon>
          </button>
        </mat-toolbar>

        <div class="page">
          <router-outlet />
        </div>
      </mat-sidenav-content>
    </mat-sidenav-container>
  `,
  styles: `
    .shell { height: 100vh; }
    .sidenav { width: 240px; }
    .brand {
      display: flex; align-items: center; gap: 8px;
      padding: 16px; font-weight: 600; font-size: 18px;
    }
    .active-link { background: rgba(63, 81, 181, 0.12); }
    .content { display: flex; flex-direction: column; }
    .user-info {
      display: flex; align-items: center; gap: 6px; font-size: 14px;
    }
    .role-badge {
      background: rgba(255,255,255,0.25); padding: 2px 8px; border-radius: 999px; font-size: 11px;
    }
    .page { flex: 1; overflow: auto; }
  `,
})
export class ShellComponent implements OnInit {
  readonly auth = inject(AuthService);
  private readonly router = inject(Router);
  readonly isMobile = toSignal(
    inject(BreakpointObserver).observe('(max-width: 768px)').pipe(map((r) => r.matches)),
    { initialValue: false },
  );

  private readonly navItems: NavItem[] = [
    { label: 'Dashboard', icon: 'dashboard', route: '/dashboard', roles: ['admin', 'analyst'] },
    { label: 'Chamados', icon: 'assignment', route: '/tickets', roles: ['admin', 'analyst', 'customer'] },
    { label: 'Clientes', icon: 'people', route: '/customers', roles: ['admin', 'analyst'] },
    { label: 'Categorias', icon: 'category', route: '/categories', roles: ['admin'] },
    { label: 'Usuários', icon: 'manage_accounts', route: '/users', roles: ['admin'] },
    { label: 'Relatórios', icon: 'bar_chart', route: '/reports', roles: ['admin', 'analyst'] },
  ];

  visibleNav(): NavItem[] {
    const role = this.auth.currentRole();
    return role ? this.navItems.filter((item) => item.roles.includes(role)) : [];
  }

  ngOnInit(): void {
    if (!this.auth.currentUser()) {
      this.auth.loadMe().subscribe({
        error: () => this.auth.logout(),
      });
    }
  }

  logout(): void {
    this.auth.logout();
    this.router.navigate(['/login']);
  }
}