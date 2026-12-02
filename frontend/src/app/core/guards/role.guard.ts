import { inject } from '@angular/core';
import { ActivatedRouteSnapshot, CanActivateFn, Router } from '@angular/router';
import { AuthService } from '../services/auth.service';

/**
 * Exige que o usuário tenha um dos perfis informados.
 * Uso: { path: 'users', canActivate: [roleGuard(['admin'])] }
 */
export const roleGuard = (allowedRoles: string[]): CanActivateFn => {
  return (_route: ActivatedRouteSnapshot) => {
    const auth = inject(AuthService);
    const router = inject(Router);

    const role = auth.currentRole();
    if (role !== null && allowedRoles.includes(role)) {
      return true;
    }
    // não voltar para '/': '/' redireciona para /dashboard, que cliente não acessa -> laço infinito que trava a aba
    if (role === null) {
      return router.createUrlTree(['/login']);
    }
    return router.createUrlTree([role === 'customer' ? '/tickets' : '/dashboard']);
  };
};