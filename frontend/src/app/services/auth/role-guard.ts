import { inject } from '@angular/core';
import { ActivatedRouteSnapshot, CanActivateFn, Router } from '@angular/router';
import { AuthService } from '../../services/auth/auth-service';

export const roleGuard = (allowedRoles: string[]): CanActivateFn => {
  return (_route: ActivatedRouteSnapshot) => {
    const auth = inject(AuthService);
    const router = inject(Router);

    const role = auth.currentRole();
    if (role !== null && allowedRoles.includes(role)) {
      return true;
    }
    if (role === null) {
      return router.createUrlTree(['/login']);
    }
    return router.createUrlTree([role === 'customer' ? '/tickets' : '/dashboard']);
  };
};