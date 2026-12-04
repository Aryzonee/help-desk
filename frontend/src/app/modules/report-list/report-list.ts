import { HttpClient } from '@angular/common/http';
import { DecimalPipe } from '@angular/common';
import { Component, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { AuthService } from '../../services/auth/auth-service';
import { MaterialModule } from '../../shared/material.module';
import {
  ApiResponse,
  REPORT_TYPE_LABELS,
  ReportResult,
  ReportRow,
  ReportType,
} from '../../shared/models/api.models';
import { environment } from '../../../environments/environment';

@Component({
  selector: 'app-report-list',
  standalone: true,
  imports: [MaterialModule, FormsModule, DecimalPipe],
  templateUrl: './report-list.html',
  styleUrl: './report-list.scss',
})
export class ReportListComponent {
  private readonly http = inject(HttpClient);
  private readonly auth = inject(AuthService);

  readonly REPORT_TYPE_LABELS = REPORT_TYPE_LABELS;
  readonly types = Object.keys(REPORT_TYPE_LABELS) as ReportType[];

  type: ReportType = 'by_status';
  dateFrom: Date | null = null;
  dateTo: Date | null = null;

  readonly result = signal<ReportResult | null>(null);
  readonly loading = signal(false);

  generate(): void {
    this.loading.set(true);
    this.fetch().subscribe({
      next: (res) => {
        this.result.set(res.data);
        this.loading.set(false);
      },
      error: () => this.loading.set(false),
    });
  }

  exportCsv(): void {
    const params = new URLSearchParams({ type: this.type });
    if (this.dateFrom) {
      params.set('date_from', this.toIso(this.dateFrom));
    }
    if (this.dateTo) {
      params.set('date_to', this.toIso(this.dateTo));
    }

    fetch(`${environment.apiUrl}/reports/export.csv?${params.toString()}`, {
      headers: { Authorization: `Bearer ${this.auth.accessToken ?? ''}` },
    })
      .then((res) => {
        if (!res.ok) {
          throw new Error('Falha na exportação');
        }
        return res.blob();
      })
      .then((blob) => {
        const url = URL.createObjectURL(blob);
        const link = document.createElement('a');
        link.href = url;
        const slug = REPORT_TYPE_LABELS[this.type].toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '').replace(/\s+/g, '-');
        link.download = `relatorio_${slug}_${this.toIso(new Date())}.csv`;
        link.click();
        URL.revokeObjectURL(url);
      });
  }

  displayedColumns(r: ReportResult): string[] {
    return r.type === 'by_priority' ? ['label', 'total', 'avg'] : ['label', 'total'];
  }

  private fetch() {
    return this.http.get<ApiResponse<ReportResult>>(`${environment.apiUrl}/reports`, {
      params: {
        type: this.type,
        date_from: this.dateFrom ? this.toIso(this.dateFrom) : '',
        date_to: this.dateTo ? this.toIso(this.dateTo) : '',
      },
    });
  }

  private toIso(date: Date): string {
    const y = date.getFullYear();
    const m = String(date.getMonth() + 1).padStart(2, '0');
    const d = String(date.getDate()).padStart(2, '0');
    return `${y}-${m}-${d}`;
  }
}