import { DatePipe } from '@angular/common';
import { Component, inject, OnInit, signal, ViewChild } from '@angular/core';
import { FormBuilder, ReactiveFormsModule } from '@angular/forms';
import { MatPaginator, PageEvent } from '@angular/material/paginator';
import { RouterLink } from '@angular/router';
import { AuthService } from '../../../core/services/auth.service';
import { MaterialModule } from '../../../shared/material.module';
import { PRIORITY_LABELS, STATUS_LABELS, TicketListItem, TicketPriority, TicketStatus } from '../../../shared/models/api.models';
import { TicketService } from '../ticket.service';

@Component({
  selector: 'app-ticket-list',
  standalone: true,
  imports: [MaterialModule, ReactiveFormsModule, RouterLink, DatePipe],
  template: `
    <div class="container">
      <div class="page-header">
        <h1>Chamados</h1>
        <button mat-raised-button color="primary" routerLink="/tickets/new">
          <mat-icon>add</mat-icon> Novo chamado
        </button>
      </div>

      <!-- Filtros avançados -->
      <mat-card class="filters">
        <mat-card-content>
          <form [formGroup]="filters" class="filter-grid">
            <mat-form-field appearance="outline">
              <mat-label>Buscar</mat-label>
              <input matInput formControlName="q" placeholder="Nº, assunto, cliente" />
            </mat-form-field>

            <mat-form-field appearance="outline">
              <mat-label>Status</mat-label>
              <mat-select formControlName="status">
                <mat-option [value]="''">Todos</mat-option>
                @for (s of statusOptions; track s) {
                  <mat-option [value]="s">{{ STATUS_LABELS[s] }}</mat-option>
                }
              </mat-select>
            </mat-form-field>

            <mat-form-field appearance="outline">
              <mat-label>Prioridade</mat-label>
              <mat-select formControlName="priority">
                <mat-option [value]="''">Todas</mat-option>
                @for (p of priorityOptions; track p) {
                  <mat-option [value]="p">{{ PRIORITY_LABELS[p] }}</mat-option>
                }
              </mat-select>
            </mat-form-field>

            @if (canAdvanceFilter()) {
              <mat-form-field appearance="outline">
                <mat-label>Cliente</mat-label>
                <input matInput formControlName="customerId" type="number" min="1" />
              </mat-form-field>
            }

            <div class="filter-actions">
              <button mat-raised-button color="primary" (click)="applyFilters()">
                <mat-icon>search</mat-icon> Filtrar
              </button>
              <button mat-stroked-button (click)="resetFilters()">
                <mat-icon>clear</mat-icon> Limpar
              </button>
            </div>
          </form>
        </mat-card-content>
      </mat-card>

      <mat-card style="margin-top: 16px">
        <mat-card-content>
          <div class="table-scroll">
          <table mat-table [dataSource]="tickets()" class="full-width">
            <ng-container matColumnDef="number">
              <th mat-header-cell *matHeaderCellDef>Número</th>
              <td mat-cell *matCellDef="let t"><strong>{{ t.number }}</strong></td>
            </ng-container>

            <ng-container matColumnDef="subject">
              <th mat-header-cell *matHeaderCellDef>Assunto</th>
              <td mat-cell *matCellDef="let t">
                <a [routerLink]="['/tickets', t.id]">{{ t.subject }}</a>
              </td>
            </ng-container>

            <ng-container matColumnDef="customer">
              <th mat-header-cell *matHeaderCellDef>Cliente</th>
              <td mat-cell *matCellDef="let t">{{ t.customer_name }}</td>
            </ng-container>

            <ng-container matColumnDef="status">
              <th mat-header-cell *matHeaderCellDef>Status</th>
              <td mat-cell *matCellDef="let t">
                <span class="status-chip status-{{ t.status }}">{{ t.status_label }}</span>
              </td>
            </ng-container>

            <ng-container matColumnDef="priority">
              <th mat-header-cell *matHeaderCellDef>Prioridade</th>
              <td mat-cell *matCellDef="let t" class="priority-{{ t.priority }}">{{ t.priority_label }}</td>
            </ng-container>

            <ng-container matColumnDef="assigned">
              <th mat-header-cell *matHeaderCellDef>Responsável</th>
              <td mat-cell *matCellDef="let t">{{ t.assigned_name ?? '—' }}</td>
            </ng-container>

            <ng-container matColumnDef="created">
              <th mat-header-cell *matHeaderCellDef>Aberto em</th>
              <td mat-cell *matCellDef="let t">{{ t.created_at | date: 'dd/MM/yyyy HH:mm' }}</td>
            </ng-container>

            <tr mat-header-row *matHeaderRowDef="columns"></tr>
            <tr mat-row *matRowDef="let row; columns: columns"></tr>
            <tr class="mat-mdc-row" *matNoDataRow>
              <td class="mat-mdc-cell" [attr.colspan]="columns.length" style="padding: 16px">
                {{ loading() ? 'Carregando…' : 'Nenhum chamado encontrado.' }}
              </td>
            </tr>
          </table>
          </div>

          <mat-paginator
            [length]="total()"
            [pageSize]="perPage()"
            [pageIndex]="pageIndex()"
            [pageSizeOptions]="[10, 20, 50]"
            (page)="onPage($event)"
            showFirstLastButtons
          ></mat-paginator>
        </mat-card-content>
      </mat-card>
    </div>
  `,
  styles: `
    .filters { margin-bottom: 4px; }
    .filter-grid { display: grid; grid-template-columns: 2fr 1fr 1fr 1fr auto; gap: 12px; align-items: start; }
    .filter-actions { display: flex; gap: 8px; padding-top: 18px; }
    .full-width { width: 100%; }
    td a { text-decoration: none; color: #3f51b5; font-weight: 500; }
    @media (max-width: 1100px) { .filter-grid { grid-template-columns: 1fr 1fr; } }
    @media (max-width: 600px) { .filter-grid { grid-template-columns: 1fr; } }
  `,
})
export class TicketListComponent implements OnInit {
  private readonly fb = inject(FormBuilder);
  private readonly ticketsSvc = inject(TicketService);
  readonly auth = inject(AuthService);

  // cliente só vê os próprios chamados: a coluna "Cliente" seria sempre ele mesmo
  readonly columns = ['number', 'subject', 'customer', 'status', 'priority', 'assigned', 'created'].filter(
    (c) => c !== 'customer' || this.auth.currentRole() !== 'customer',
  );

  readonly tickets = signal<TicketListItem[]>([]);
  readonly total = signal(0);
  readonly perPage = signal(20);
  // vem da resposta: filtrar/limpar volta para a página 1 e o paginador precisa acompanhar
  readonly pageIndex = signal(0);
  readonly loading = signal(false);

  readonly STATUS_LABELS = STATUS_LABELS;
  readonly PRIORITY_LABELS = PRIORITY_LABELS;
  readonly statusOptions = Object.keys(STATUS_LABELS) as TicketStatus[];
  readonly priorityOptions = Object.keys(PRIORITY_LABELS) as TicketPriority[];

  readonly filters = this.fb.nonNullable.group({
    q: [''],
    status: [''] as ('' | TicketStatus)[],
    priority: [''] as ('' | TicketPriority)[],
    customerId: ['' as string | number],
  });

  ngOnInit(): void {
    this.load(1);
  }

  canAdvanceFilter(): boolean {
    return this.auth.currentRole() !== 'customer';
  }

  applyFilters(): void {
    this.load(1);
  }

  resetFilters(): void {
    this.filters.reset();
    this.load(1);
  }

  onPage(event: PageEvent): void {
    this.perPage.set(event.pageSize);
    this.load(event.pageIndex + 1);
  }

  private load(page: number): void {
    const f = this.filters.getRawValue();
    this.loading.set(true);

    this.ticketsSvc
      .search({
        q: f.q || undefined,
        status: f.status || undefined,
        priority: f.priority || undefined,
        category_id: undefined,
        customer_id: f.customerId ? Number(f.customerId) : undefined,
        page,
        per_page: this.perPage(),
      })
      .subscribe({
        next: (result) => {
          this.tickets.set(result.data);
          this.total.set(result.meta.total);
          this.perPage.set(result.meta.per_page);
          this.pageIndex.set(result.meta.page - 1);
        },
        error: () => this.loading.set(false),
        complete: () => this.loading.set(false),
      });
  }
}