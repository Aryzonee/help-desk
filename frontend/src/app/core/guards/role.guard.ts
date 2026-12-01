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
    const allowed = role !== null && allowedRoles.includes(role);
    return allowed ? true : router.createUrlTree(['/']);
  };
};