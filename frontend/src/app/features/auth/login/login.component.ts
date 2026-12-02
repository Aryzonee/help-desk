import { Component, inject } from '@angular/core';
import { FormBuilder, ReactiveFormsModule, Validators } from '@angular/forms';
import { Router } from '@angular/router';
import { AuthService } from '../../../core/services/auth.service';
import { MaterialModule } from '../../../shared/material.module';

@Component({
  selector: 'app-login',
  standalone: true,
  imports: [MaterialModule, ReactiveFormsModule],
  template: `
    <div class="login-page">
      <mat-card class="login-card">
        <mat-card-header>
          <mat-icon mat-card-avatar class="login-icon">support_agent</mat-icon>
          <mat-card-title>Help Desk</mat-card-title>
          <mat-card-subtitle>Acesse o sistema de chamados</mat-card-subtitle>
        </mat-card-header>

        <mat-card-content>
          <form [formGroup]="form" (ngSubmit)="submit()">
            <mat-form-field appearance="outline" class="full-width">
              <mat-label>E-mail</mat-label>
              <input matInput type="email" formControlName="email" autocomplete="email" />
              @if (form.controls.email.invalid && form.controls.email.touched) {
                <mat-error>Informe um e-mail válido.</mat-error>
              }
            </mat-form-field>

            <mat-form-field appearance="outline" class="full-width">
              <mat-label>Senha</mat-label>
              <input matInput type="password" formControlName="password" autocomplete="current-password" />
              @if (form.controls.password.invalid && form.controls.password.touched) {
                <mat-error>A senha é obrigatória.</mat-error>
              }
            </mat-form-field>

            @if (loading) {
              <mat-progress-bar mode="indeterminate"></mat-progress-bar>
            }

            <div class="card-actions">
              <button mat-raised-button color="primary" type="submit" [disabled]="form.invalid || loading">
                Entrar
              </button>
            </div>
          </form>
        </mat-card-content>
      </mat-card>
    </div>
  `,
  styles: `
    .login-page {
      height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      background: linear-gradient(135deg, #303f9f 0%, #1a237e 100%);
    }
    .login-card { width: 380px; padding: 16px; }
    .login-icon {
      font-size: 40px; width: 40px; height: 40px; color: #3f51b5;
    }
    mat-card-header { display: flex; flex-direction: column; align-items: center; gap: 4px; margin-bottom: 12px; text-align: center; }
  `,
})
export class LoginComponent {
  private readonly fb = inject(FormBuilder);
  private readonly auth = inject(AuthService);
  private readonly router = inject(Router);

  loading = false;

  readonly form = this.fb.nonNullable.group({
    email: ['', [Validators.required, Validators.email]],
    password: ['', [Validators.required]],
  });

  submit(): void {
    if (this.form.invalid) {
      return;
    }

    this.loading = true;
    const { email, password } = this.form.getRawValue();

    this.auth.login(email, password).subscribe({
      next: () => {
        this.auth.loadMe().subscribe({
          next: (me) => {
            const target = me.user.role === 'customer' ? '/tickets' : '/dashboard';
            this.router.navigate([target]);
          },
          error: () => this.router.navigate(['/dashboard']),
        });
      },
      error: () => (this.loading = false),
    });
  }
}