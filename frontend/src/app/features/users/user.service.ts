import { HttpClient } from '@angular/common/http';
import { inject, Injectable } from '@angular/core';
import { map, Observable } from 'rxjs';
import { environment } from '../../../environments/environment';
import { ApiResponse, Paged, Role, User } from '../../shared/models/api.models';

export interface UserPayload {
  name: string;
  email: string;
  role: Role;
  password?: string;
}

@Injectable({ providedIn: 'root' })
export class UserService {
  private readonly http = inject(HttpClient);

  search(role: string, page = 1, perPage = 100): Observable<Paged<User>> {
    return this.http
      .get<ApiResponse<User[]>>(`${environment.apiUrl}/users`, {
        params: { role, page: String(page), per_page: String(perPage) },
      })
      .pipe(map((res) => ({ data: res.data, meta: res.meta! })));
  }

  create(payload: UserPayload): Observable<User> {
    return this.http
      .post<ApiResponse<User>>(`${environment.apiUrl}/users`, payload)
      .pipe(map((res) => res.data));
  }

  update(id: number, payload: UserPayload): Observable<User> {
    return this.http
      .put<ApiResponse<User>>(`${environment.apiUrl}/users/${id}`, payload)
      .pipe(map((res) => res.data));
  }

  deactivate(id: number): Observable<void> {
    return this.http.delete<void>(`${environment.apiUrl}/users/${id}`);
  }

  activate(id: number): Observable<void> {
    return this.http.post<void>(`${environment.apiUrl}/users/${id}/activate`, {});
  }
}