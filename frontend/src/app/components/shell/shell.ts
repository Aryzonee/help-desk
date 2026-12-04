import { BreakpointObserver } from '@angular/cdk/layout';
import { Component, inject, OnInit } from '@angular/core';
import { toSignal } from '@angular/core/rxjs-interop';
import { map } from 'rxjs';
import { Router, RouterLink, RouterLinkActive, RouterOutlet } from '@angular/router';
import { AuthService } from '../../services/auth/auth-service';
import { MaterialModule } from '../../shared/material.module';

interface NavItem {
  label: string;
  icon: string;
  route: string;
  roles: string[];
}

@Component({
  selector: 'app-shell',
  standalone: true,
  imports: [MaterialModule, RouterOutlet, RouterLink, RouterLinkActive],
  templateUrl: './shell.html',
  styleUrl: './shell.scss',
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