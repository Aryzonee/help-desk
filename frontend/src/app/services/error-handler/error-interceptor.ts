import { HttpErrorResponse, HttpInterceptorFn } from '@angular/common/http';
import { inject } from '@angular/core';
import { ErrorHandlerService } from './error-handler-service';
import { catchError, switchMap, throwError } from 'rxjs';
import { AuthService } from '../../services/auth/auth-service';

export const errorInterceptor: HttpInterceptorFn = (req, next) => {
  const auth = inject(AuthService);
  const errorHandler = inject(ErrorHandlerService);

  const expire = (error: HttpErrorResponse) => {
    auth.logout();
    errorHandler.handleError(error, 'Sessão expirada. Faça login novamente.', 4000);
    return throwError(() => error);
  };

  return next(req).pipe(
    catchError((error: HttpErrorResponse) => {
      const isAuthCall = req.url.includes('/auth/login') || req.url.includes('/auth/refresh');
      if (error.status === 401 && !isAuthCall) {
        if (!auth.hasRefreshToken()) {
          return expire(error);
        }
        return auth.refresh().pipe(
          switchMap((tokens) => next(req.clone({ setHeaders: { Authorization: `Bearer ${tokens.access_token}` } }))),
          catchError(() => expire(error)),
        );
      }
      if (error.status === 401 && req.url.includes('/auth/refresh')) {
        return throwError(() => error);
      }

      errorHandler.handleError(error);

      return throwError(() => error);
    }),
  );
};