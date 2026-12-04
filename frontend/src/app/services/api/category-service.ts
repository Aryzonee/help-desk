import { HttpClient } from '@angular/common/http';
import { inject, Injectable } from '@angular/core';
import { map, Observable } from 'rxjs';
import { environment } from '../../../environments/environment';
import { ApiResponse, Category, Paged } from '../../shared/models/api.models';

export interface CategoryPayload {
  name: string;
  description?: string | null;
  parent_id?: number | null;
}

@Injectable({ providedIn: 'root' })
export class CategoryService {
  private readonly http = inject(HttpClient);

  search(q = '', page = 1, perPage = 100): Observable<Paged<Category>> {
    return this.http
      .get<ApiResponse<Category[]>>(`${environment.apiUrl}/categories`, {
        params: { q, page: String(page), per_page: String(perPage) },
      })
      .pipe(map((res) => ({ data: res.data, meta: res.meta! })));
  }

  create(payload: CategoryPayload): Observable<Category> {
    return this.http
      .post<ApiResponse<Category>>(`${environment.apiUrl}/categories`, payload)
      .pipe(map((res) => res.data));
  }

  update(id: number, payload: CategoryPayload): Observable<Category> {
    return this.http
      .put<ApiResponse<Category>>(`${environment.apiUrl}/categories/${id}`, payload)
      .pipe(map((res) => res.data));
  }

  deactivate(id: number): Observable<void> {
    return this.http.delete<void>(`${environment.apiUrl}/categories/${id}`);
  }

  activate(id: number): Observable<void> {
    return this.http.post<void>(`${environment.apiUrl}/categories/${id}/activate`, {});
  }
}