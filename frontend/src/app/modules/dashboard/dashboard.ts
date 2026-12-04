import { DatePipe } from '@angular/common';
import { HttpClient } from '@angular/common/http';
import { Component, inject, OnInit, signal } from '@angular/core';
import { RouterLink } from '@angular/router';
import { environment } from '../../../environments/environment';
import { MaterialModule } from '../../shared/material.module';
import { ApiResponse, Indicators, STATUS_LABELS, TicketStatus } from '../../shared/models/api.models';

@Component({
  selector: 'app-dashboard',
  standalone: true,
  imports: [MaterialModule, DatePipe, RouterLink],
  templateUrl: './dashboard.html',
  styleUrl: './dashboard.scss',
})
export class DashboardComponent implements OnInit {
  private readonly http = inject(HttpClient);

  readonly loading = signal(true);
  readonly data = signal<Indicators | null>(null);

  statusLabel(status: string): string {
    return STATUS_LABELS[status as TicketStatus] ?? status;
  }

  ngOnInit(): void {
    this.http
      .get<ApiResponse<Indicators>>(`${environment.apiUrl}/dashboard/indicators`)
      .subscribe((res) => {
        this.data.set(res.data);
        this.loading.set(false);
      });
  }

  total(rows: { total: string }[]): number {
    return rows.reduce((sum, r) => sum + Number(r.total), 0);
  }

  percent(value: string, total: number): number {
    return total === 0 ? 0 : Math.round((Number(value) / total) * 100);
  }
}