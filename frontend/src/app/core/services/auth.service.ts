import { HttpClient } from '@angular/common/http';
import { inject, Injectable, signal } from '@angular/core';
import { Router } from '@angular/router';
import { map, Observable, tap } from 'rxjs';
import { environment } from '../../../environments/environment';
import { ApiResponse, LoginResponse, MeResponse, Role, User } from '../../shared/models/api.models';

const TOKEN_KEY = 'hd.access_token';
const REFRESH_KEY = 'hd.refresh_token';

/**
 * Serviço de autenticação: login, refresh, estado do usuário logado.
 */
@Injectable({ providedIn: 'root' })
export class AuthService {
  private readonly http = inject(HttpClient);
  private readonly router = inject(Router);

  /** Usuário logado (perfil + papel), carregado em /auth/me. */
  readonly currentUser = signal<User | null>(null);
  readonly customerId = signal<number | null>(null);

  get accessToken(): string | null {
    return localStorage.getItem(TOKEN_KEY);
  }

  isAuthenticated(): boolean {
    return this.accessToken !== null;
  }

  hasRefreshToken(): boolean {
    return localStorage.getItem(REFRESH_KEY) !== null;
  }

  login(email: string, password: string): Observable<LoginResponse> {
    return this.http
      .post<ApiResponse<LoginResponse>>(`${environment.apiUrl}/auth/login`, { email, password })
      .pipe(
        map((res) => res.data),
        tap((tokens) => {
          localStorage.setItem(TOKEN_KEY, tokens.access_token);
          localStorage.setItem(REFRESH_KEY, tokens.refresh_token);
        }),
      );
  }

  refresh(): Observable<LoginResponse> {
    const refreshToken = localStorage.getItem(REFRESH_KEY);
    if (!refreshToken) {
      throw new Error('Sem refresh token');
    }
    return this.http
      .post<ApiResponse<LoginResponse>>(`${environment.apiUrl}/auth/refresh`, {
        refresh_token: refreshToken,
      })
      .pipe(
        map((res) => res.data),
        tap((tokens) => {
          localStorage.setItem(TOKEN_KEY, tokens.access_token);
          localStorage.setItem(REFRESH_KEY, tokens.refresh_token);
        }),
      );
  }

  loadMe(): Observable<MeResponse> {
    return this.http.get<ApiResponse<MeResponse>>(`${environment.apiUrl}/auth/me`).pipe(
      map((res) => res.data),
      tap((me) => {
        this.currentUser.set(me.user);
        this.customerId.set(me.customer_id);
      }),
    );
  }

  hasRole(...roles: string[]): boolean {
    const role = this.currentRole();
    return role !== null && roles.includes(role);
  }

  /** Perfil do usuário: do estado carregado ou, na ausência dele, dos claims do JWT. */
  currentRole(): Role | null {
    const cached = this.currentUser()?.role;
    if (cached) {
      return cached;
    }
    return this.roleFromToken();
  }

  private roleFromToken(): Role | null {
    const token = this.accessToken;
    if (!token) {
      return null;
    }
    try {
      const payload = JSON.parse(atob(token.split('.')[1]));
      return (payload.role as Role) ?? null;
    } catch {
      return null;
    }
  }

  logout(): void {
    localStorage.removeItem(TOKEN_KEY);
    localStorage.removeItem(REFRESH_KEY);
    this.currentUser.set(null);
    this.customerId.set(null);
    this.router.navigate(['/login']);
  }
}