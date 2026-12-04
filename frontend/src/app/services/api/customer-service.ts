import { HttpClient } from '@angular/common/http';
import { inject, Injectable } from '@angular/core';
import { map, Observable } from 'rxjs';
import { environment } from '../../../environments/environment';
import { ApiResponse, Customer, Paged } from '../../shared/models/api.models';

export interface CustomerPayload {
  name: string;
  email: string;
  document?: string;
  phone?: string | null;
  password?: string | null;
}

@Injectable({ providedIn: 'root' })
export class CustomerService {
  private readonly http = inject(HttpClient);

  search(q = '', page = 1, perPage = 100): Observable<Paged<Customer>> {
    return this.http
      .get<ApiResponse<Customer[]>>(`${environment.apiUrl}/customers`, {
        params: { q, page: String(page), per_page: String(perPage) },
      })
      .pipe(map((res) => ({ data: res.data, meta: res.meta! })));
  }

  create(payload: CustomerPayload): Observable<Customer> {
    return this.http
      .post<ApiResponse<Customer>>(`${environment.apiUrl}/customers`, payload)
      .pipe(map((res) => res.data));
  }

  update(id: number, payload: CustomerPayload): Observable<Customer> {
    return this.http
      .put<ApiResponse<Customer>>(`${environment.apiUrl}/customers/${id}`, payload)
      .pipe(map((res) => res.data));
  }

  deactivate(id: number): Observable<void> {
    return this.http.delete<void>(`${environment.apiUrl}/customers/${id}`);
  }

  activate(id: number): Observable<void> {
    return this.http.post<void>(`${environment.apiUrl}/customers/${id}/activate`, {});
  }
}