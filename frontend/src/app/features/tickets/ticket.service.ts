import { HttpClient, HttpParams } from '@angular/common/http';
import { inject, Injectable } from '@angular/core';
import { map, Observable } from 'rxjs';
import { environment } from '../../../environments/environment';
import {
  ApiResponse,
  Attachment,
  Paged,
  TicketDetail,
  TicketDetailResponse,
  TicketListItem,
  TicketPriority,
  TicketStatus,
} from '../../shared/models/api.models';

export interface TicketListParams {
  q?: string;
  status?: TicketStatus;
  priority?: TicketPriority;
  category_id?: number;
  customer_id?: number;
  assigned_to?: number;
  date_from?: string;
  date_to?: string;
  page?: number;
  per_page?: number;
}

@Injectable({ providedIn: 'root' })
export class TicketService {
  private readonly http = inject(HttpClient);

  search(params: TicketListParams): Observable<Paged<TicketListItem>> {
    let httpParams = new HttpParams();
    Object.entries(params).forEach(([key, value]) => {
      if (value !== undefined && value !== null && value !== '') {
        httpParams = httpParams.set(key, String(value));
      }
    });

    return this.http
      .get<ApiResponse<TicketListItem[]>>(`${environment.apiUrl}/tickets`, { params: httpParams })
      .pipe(map((res) => ({ data: res.data, meta: res.meta! })));
  }

  getById(id: number): Observable<TicketDetailResponse> {
    return this.http
      .get<ApiResponse<TicketDetailResponse>>(`${environment.apiUrl}/tickets/${id}`)
      .pipe(map((res) => res.data));
  }

  create(payload: {
    subject: string;
    description: string;
    customer_id?: number | null;
    category_id?: number | null;
    priority: TicketPriority;
    due_at?: string | null;
  }): Observable<TicketDetail> {
    return this.http
      .post<ApiResponse<TicketDetail>>(`${environment.apiUrl}/tickets`, payload)
      .pipe(map((res) => res.data));
  }

  update(
    id: number,
    payload: {
      subject: string;
      description: string;
      category_id?: number | null;
      priority: TicketPriority;
      due_at?: string | null;
    },
  ): Observable<TicketDetail> {
    return this.http
      .put<ApiResponse<TicketDetail>>(`${environment.apiUrl}/tickets/${id}`, payload)
      .pipe(map((res) => res.data));
  }

  close(id: number): Observable<TicketDetail> {
    return this.http
      .post<ApiResponse<TicketDetail>>(`${environment.apiUrl}/tickets/${id}/close`, {})
      .pipe(map((res) => res.data));
  }

  assign(id: number, analystId: number): Observable<TicketDetail> {
    return this.http
      .post<ApiResponse<TicketDetail>>(`${environment.apiUrl}/tickets/${id}/assign`, { assigned_to: analystId })
      .pipe(map((res) => res.data));
  }

  comment(id: number, content: string): Observable<TicketDetail> {
    return this.http
      .post<ApiResponse<TicketDetail>>(`${environment.apiUrl}/tickets/${id}/comments`, { content })
      .pipe(map((res) => res.data));
  }

  listAttachments(ticketId: number): Observable<Attachment[]> {
    return this.http
      .get<ApiResponse<Attachment[]>>(`${environment.apiUrl}/tickets/${ticketId}/attachments`)
      .pipe(map((res) => res.data));
  }

  upload(ticketId: number, file: File): Observable<Attachment> {
    const formData = new FormData();
    formData.append('ticket_id', String(ticketId));
    formData.append('file', file);

    return this.http
      .post<ApiResponse<Attachment>>(`${environment.apiUrl}/attachments`, formData)
      .pipe(map((res) => res.data));
  }

  // via HttpClient para o interceptor anexar o token (um <a href> direto recebe 401)
  download(attachmentId: number): Observable<Blob> {
    return this.http.get(`${environment.apiUrl}/attachments/${attachmentId}/download`, { responseType: 'blob' });
  }
}