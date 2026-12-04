import { HttpErrorResponse } from '@angular/common/http';
import { inject, Injectable } from '@angular/core';
import { MatSnackBar } from '@angular/material/snack-bar';

@Injectable({ providedIn: 'root' })
export class ErrorHandlerService {
  private readonly snackbar = inject(MatSnackBar);

  handleError(error: HttpErrorResponse, fallback = 'Erro inesperado. Tente novamente.', duration = 5000): void {
    const fieldErrors = Object.values(error.error?.errors ?? {}) as string[];
    this.snackbar.open(fieldErrors[0] ?? error.error?.message ?? fallback, 'OK', { duration });
  }
}
