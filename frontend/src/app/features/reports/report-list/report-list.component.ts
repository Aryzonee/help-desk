import { HttpClient } from '@angular/common/http';
import { DecimalPipe } from '@angular/common';
import { Component, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { AuthService } from '../../../core/services/auth.service';
import { MaterialModule } from '../../../shared/material.module';
import {
  ApiResponse,
  REPORT_TYPE_LABELS,
  ReportResult,
  ReportRow,
  ReportType,
} from '../../../shared/models/api.models';
import { environment } from '../../../../environments/environment';

@Component({
  selector: 'app-report-list',
  standalone: true,
  imports: [MaterialModule, FormsModule, DecimalPipe],
  template: `
    <div class="container">
      <div class="page-header">
        <h1>Relatórios</h1>
      </div>

      <mat-card>
        <mat-card-content>
          <div class="controls">
            <mat-form-field appearance="outline">
              <mat-label>Tipo de relatório</mat-label>
              <mat-select [(ngModel)]="type">
                @for (t of types; track t) {
                  <mat-option [value]="t">{{ REPORT_TYPE_LABELS[t] }}</mat-option>
                }
              </mat-select>
            </mat-form-field>

            <mat-form-field appearance="outline">
              <mat-label>De</mat-label>
              <input matInput [matDatepicker]="from" [(ngModel)]="dateFrom" />
              <mat-datepicker-toggle matSuffix [for]="from"></mat-datepicker-toggle>
              <mat-datepicker #from></mat-datepicker>
            </mat-form-field>

            <mat-form-field appearance="outline">
              <mat-label>Até</mat-label>
              <input matInput [matDatepicker]="to" [(ngModel)]="dateTo" />
              <mat-datepicker-toggle matSuffix [for]="to"></mat-datepicker-toggle>
              <mat-datepicker #to></mat-datepicker>
            </mat-form-field>

            <div class="control-actions">
              <button mat-raised-button color="primary" (click)="generate()">
                <mat-icon>calculate</mat-icon> Gerar
              </button>
              <button mat-stroked-button color="accent" (click)="exportCsv()" [disabled]="!result()">
                <mat-icon>download</mat-icon> Exportar CSV
              </button>
            </div>
          </div>
        </mat-card-content>
      </mat-card>

      @if (loading()) {
        <mat-progress-bar mode="indeterminate" style="margin-top: 16px"></mat-progress-bar>
      }

      @if (result(); as r) {
        <mat-card style="margin-top: 16px">
          <mat-card-title>{{ r.type_label }}</mat-card-title>
          <mat-card-subtitle>Total de chamados: {{ r.totals.tickets }}</mat-card-subtitle>
          <mat-card-content>
            <table mat-table [dataSource]="r.rows" class="full-width">
              <ng-container matColumnDef="label">
                <th mat-header-cell *matHeaderCellDef>Grupo</th>
                <td mat-cell *matCellDef="let row">{{ row.label }}</td>
              </ng-container>
              <ng-container matColumnDef="total">
                <th mat-header-cell *matHeaderCellDef>Total</th>
                <td mat-cell *matCellDef="let row">{{ row.total }}</td>
              </ng-container>
              @if (r.type === 'by_priority') {
                <ng-container matColumnDef="avg">
                  <th mat-header-cell *matHeaderCellDef>Tempo médio (h)</th>
                  <td mat-cell *matCellDef="let row">{{ row.avg_hours ? (row.avg_hours | number: '1.1-1') : '—' }}</td>
                </ng-container>
              }

              <tr mat-header-row *matHeaderRowDef="displayedColumns(r)"></tr>
              <tr mat-row *matRowDef="let row; columns: displayedColumns(r)"></tr>
            </table>
          </mat-card-content>
        </mat-card>
      }
    </div>
  `,
  styles: `
    .controls { display: flex; gap: 16px; align-items: start; flex-wrap: wrap; }
    .control-actions { display: flex; gap: 8px; padding-top: 18px; }
    .full-width { width: 100%; }
  `,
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

    // fetch + Blob para anexar o header Authorization (interceptors não atuam em <a href>).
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
        // "Por analista" -> "por-analista" (sem acentos/espaços no nome do arquivo)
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