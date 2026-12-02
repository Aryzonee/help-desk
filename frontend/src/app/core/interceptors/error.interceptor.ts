import { HttpErrorResponse, HttpInterceptorFn } from '@angular/common/http';
import { inject } from '@angular/core';
import { MatSnackBar } from '@angular/material/snack-bar';
import { catchError, switchMap, throwError } from 'rxjs';
import { AuthService } from '../services/auth.service';

/**
 * Tratamento global de erros HTTP.
 * 401: tenta renovar a sessão com o refresh token e repete a requisição uma vez;
 * se a renovação falhar, faz logout. Demais erros: snackbar.
 */
export const errorInterceptor: HttpInterceptorFn = (req, next) => {
  const auth = inject(AuthService);
  const snackbar = inject(MatSnackBar);

  const expire = (error: HttpErrorResponse) => {
    auth.logout();
    snackbar.open(error.error?.message ?? 'Sessão expirada. Faça login novamente.', 'OK', { duration: 4000 });
    return throwError(() => error);
  };

  return next(req).pipe(
    catchError((error: HttpErrorResponse) => {
      const isAuthCall = req.url.includes('/auth/login') || req.url.includes('/auth/refresh');
      if (error.status === 401 && !isAuthCall) {
        if (!auth.hasRefreshToken()) {
          return expire(error);
        }
        // o token de acesso dura 1h; sem isto o usuário era deslogado a cada hora
        return auth.refresh().pipe(
          switchMap((tokens) => next(req.clone({ setHeaders: { Authorization: `Bearer ${tokens.access_token}` } }))),
          catchError(() => expire(error)),
        );
      }
      if (error.status === 401 && req.url.includes('/auth/refresh')) {
        return throwError(() => error);
      }

      const message = error.error?.message ?? 'Erro inesperado. Tente novamente.';
      snackbar.open(message, 'OK', { duration: 5000 });

      return throwError(() => error);
    }),
  );
};