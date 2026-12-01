import { HttpErrorResponse, HttpInterceptorFn } from '@angular/common/http';
import { inject } from '@angular/core';
import { MatSnackBar } from '@angular/material/snack-bar';
import { catchError, throwError } from 'rxjs';
import { AuthService } from '../services/auth.service';

/** Tratamento global de erros HTTP: 401 -> logout, demais -> snackbar. */
export const errorInterceptor: HttpInterceptorFn = (req, next) => {
  const auth = inject(AuthService);
  const snackbar = inject(MatSnackBar);

  return next(req).pipe(
    catchError((error: HttpErrorResponse) => {
      if (error.status === 401 && !req.url.includes('/auth/login')) {
        auth.logout();
        snackbar.open('Sessão expirada. Faça login novamente.', 'OK', { duration: 4000 });
        return throwError(() => error);
      }

      const message = error.error?.message ?? 'Erro inesperado. Tente novamente.';
      snackbar.open(message, 'OK', { duration: 5000 });

      return throwError(() => error);
    }),
  );
};