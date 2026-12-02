import { Component, inject, signal, ViewChild } from '@angular/core';
import { FormBuilder, ReactiveFormsModule, Validators } from '@angular/forms';
import { MatDialog, MatDialogRef } from '@angular/material/dialog';
import { PageEvent } from '@angular/material/paginator';
import { MaterialModule } from '../../../shared/material.module';
import { Customer } from '../../../shared/models/api.models';
import { CustomerService } from '../customer.service';

@Component({
  selector: 'app-customer-form-dialog',
  standalone: true,
  imports: [MaterialModule, ReactiveFormsModule],
  template: `
    <h2 mat-dialog-title>{{ data ? 'Editar cliente' : 'Novo cliente' }}</h2>
    <mat-dialog-content>
      <form [formGroup]="form" class="dialog-form">
        <mat-form-field appearance="outline" class="full-width">
          <mat-label>Nome</mat-label>
          <input matInput formControlName="name" />
        </mat-form-field>
        <mat-form-field appearance="outline" class="full-width">
          <mat-label>E-mail</mat-label>
          <input matInput type="email" formControlName="email" />
        </mat-form-field>
        <mat-form-field appearance="outline" class="full-width">
          <mat-label>CPF/CNPJ</mat-label>
          <input matInput formControlName="document" maxlength="18" [attr.disabled]="editing ? '' : null" />
          @if (form.controls.document.invalid) {
            <mat-error>Informe um CPF (11 dígitos) ou CNPJ (14 dígitos), com ou sem pontuação.</mat-error>
          }
        </mat-form-field>
        <mat-form-field appearance="outline" class="full-width">
          <mat-label>Telefone</mat-label>
          <input matInput formControlName="phone" />
        </mat-form-field>
        @if (editing) {
          <mat-hint>O documento não pode ser alterado.</mat-hint>
        } @else {
          <mat-form-field appearance="outline" class="full-width">
            <mat-label>Senha de acesso (opcional)</mat-label>
            <input matInput type="password" formControlName="password" />
            <mat-hint>Cria uma conta de acesso do cliente.</mat-hint>
          </mat-form-field>
        }
      </form>
    </mat-dialog-content>
    <mat-dialog-actions align="end">
      <button mat-button (click)="cancel()">Cancelar</button>
      <button mat-raised-button color="primary" [disabled]="form.invalid" (click)="save()">Salvar</button>
    </mat-dialog-actions>
  `,
  styles: `
    .dialog-form { display: flex; flex-direction: column; gap: 4px; min-width: 420px; }
    @media (max-width: 600px) { .dialog-form { min-width: 0; } }
  `,
})
export class CustomerFormDialogComponent {
  readonly fb = inject(FormBuilder);
  private readonly dialogRef = inject(MatDialogRef<CustomerFormDialogComponent>);

  readonly data: Partial<Customer> | null = this.dialogRef._containerInstance?._config?.data as
    | Partial<Customer>
    | null
    | undefined ?? null;
  readonly editing = this.data !== null;

  readonly form = this.fb.nonNullable.group({
    name: ['', [Validators.required, Validators.minLength(3)]],
    email: ['', [Validators.required, Validators.email]],
    document: ['', [Validators.required, Validators.pattern(/^\d{3}\.?\d{3}\.?\d{3}-?\d{2}$|^\d{2}\.?\d{3}\.?\d{3}\/?\d{4}-?\d{2}$/)]],
    phone: [''],
    password: ['', [Validators.minLength(8), Validators.maxLength(72)]],
  });

  constructor() {
    if (this.data) {
      this.form.patchValue({
        name: this.data.name ?? '',
        email: this.data.email ?? '',
        document: this.data.document ?? '',
        phone: this.data.phone ?? '',
      });
      this.form.controls.password.disable({ emitEvent: false });
      this.form.controls.document.disable({ emitEvent: false });
    }
  }

  cancel(): void {
    this.dialogRef.close();
  }

  save(): void {
    const raw = this.form.getRawValue();
    const payload: Record<string, unknown> = {
      name: raw.name,
      email: raw.email,
      phone: raw.phone || null,
    };
    if (!this.editing) {
      payload['document'] = raw.document.replace(/\D/g, '');
      if (raw.password) {
        payload['password'] = raw.password;
      }
    }
    this.dialogRef.close(payload);
  }
}

/**
 * Lista de clientes com CRUD em dialog.
 */
@Component({
  selector: 'app-customer-list',
  standalone: true,
  imports: [MaterialModule],
  template: `
    <div class="container">
      <div class="page-header">
        <h1>Clientes</h1>
        <button mat-raised-button color="primary" (click)="openCreate()">
          <mat-icon>add</mat-icon> Novo cliente
        </button>
      </div>

      <mat-card>
        <mat-card-content>
          <mat-form-field appearance="outline" class="full-width">
            <mat-label>Buscar cliente</mat-label>
            <input matInput (input)="onSearch($event)" placeholder="Nome, e-mail ou documento" />
          </mat-form-field>

          <div class="table-scroll">
          <table mat-table [dataSource]="customers()" class="full-width">
            <ng-container matColumnDef="name">
              <th mat-header-cell *matHeaderCellDef>Nome</th>
              <td mat-cell *matCellDef="let c">{{ c.name }}</td>
            </ng-container>
            <ng-container matColumnDef="email">
              <th mat-header-cell *matHeaderCellDef>E-mail</th>
              <td mat-cell *matCellDef="let c">{{ c.email }}</td>
            </ng-container>
            <ng-container matColumnDef="document">
              <th mat-header-cell *matHeaderCellDef>Documento</th>
              <td mat-cell *matCellDef="let c">{{ c.document }}</td>
            </ng-container>
            <ng-container matColumnDef="phone">
              <th mat-header-cell *matHeaderCellDef>Telefone</th>
              <td mat-cell *matCellDef="let c">{{ c.phone ?? '—' }}</td>
            </ng-container>
            <ng-container matColumnDef="status">
              <th mat-header-cell *matHeaderCellDef>Status</th>
              <td mat-cell *matCellDef="let c">{{ c.is_active ? 'Ativo' : 'Inativo' }}</td>
            </ng-container>
            <ng-container matColumnDef="actions">
              <th mat-header-cell *matHeaderCellDef></th>
              <td mat-cell *matCellDef="let c">
                <button mat-icon-button (click)="openEdit(c)" [attr.aria-label]="'Editar ' + c.name"><mat-icon>edit</mat-icon></button>
                @if (c.is_active) {
                  <button mat-icon-button (click)="deactivate(c)" matTooltip="Desativar" [attr.aria-label]="'Desativar ' + c.name">
                    <mat-icon>person_off</mat-icon>
                  </button>
                } @else {
                  <button mat-icon-button (click)="activate(c)" matTooltip="Reativar" [attr.aria-label]="'Reativar ' + c.name">
                    <mat-icon>person_add</mat-icon>
                  </button>
                }
              </td>
            </ng-container>

            <tr mat-header-row *matHeaderRowDef="columns"></tr>
            <tr mat-row *matRowDef="let row; columns: columns"></tr>
          </table>
          </div>
          <mat-paginator
            [length]="total()"
            [pageSize]="perPage()"
            [pageIndex]="pageIndex()"
            [pageSizeOptions]="[10, 20, 50, 100]"
            (page)="onPage($event)"
            showFirstLastButtons
          ></mat-paginator>
        </mat-card-content>
      </mat-card>
    </div>
  `,
})
export class CustomerListComponent {
  private readonly dialog = inject(MatDialog);
  private readonly customersSvc = inject(CustomerService);

  readonly columns = ['name', 'email', 'document', 'phone', 'status', 'actions'];
  readonly customers = signal<Customer[]>([]);
  readonly total = signal(0);
  readonly perPage = signal(20);
  readonly pageIndex = signal(0);
  private searchTerm = '';

  constructor() {
    this.load();
  }

  private load(page = this.pageIndex() + 1): void {
    this.customersSvc.search(this.searchTerm, page, this.perPage()).subscribe((res) => {
      this.customers.set(res.data);
      this.total.set(res.meta.total);
      this.pageIndex.set(res.meta.page - 1);
    });
  }

  onSearch(event: Event): void {
    this.searchTerm = (event.target as HTMLInputElement).value;
    this.load(1);
  }

  onPage(event: PageEvent): void {
    this.perPage.set(event.pageSize);
    this.load(event.pageIndex + 1);
  }

  openCreate(): void {
    this.dialog
      .open(CustomerFormDialogComponent, { width: '480px', data: null })
      .afterClosed()
      .subscribe((payload?: Record<string, unknown>) => {
        if (payload) {
          this.customersSvc.create(payload as never).subscribe(() => this.load());
        }
      });
  }

  openEdit(customer: Customer): void {
    this.dialog
      .open(CustomerFormDialogComponent, { width: '480px', data: customer })
      .afterClosed()
      .subscribe((payload?: Record<string, unknown>) => {
        if (payload) {
          this.customersSvc.update(customer.id, payload as never).subscribe(() => this.load());
        }
      });
  }

  deactivate(customer: Customer): void {
    const login = customer.user_id ? ' O acesso ao portal também será desativado.' : '';
    if (!confirm(`Desativar o cliente ${customer.name}? Os chamados e o histórico são mantidos.${login}`)) {
      return;
    }
    this.customersSvc.deactivate(customer.id).subscribe(() => this.load());
  }

  activate(customer: Customer): void {
    const login = customer.user_id ? ' O acesso ao portal também será reativado, com a senha anterior.' : '';
    if (!confirm(`Reativar o cliente ${customer.name}?${login}`)) {
      return;
    }
    this.customersSvc.activate(customer.id).subscribe(() => this.load());
  }
}