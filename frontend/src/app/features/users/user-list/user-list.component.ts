import { Component, inject, signal } from '@angular/core';
import { FormBuilder, ReactiveFormsModule, Validators } from '@angular/forms';
import { MatDialog, MatDialogRef } from '@angular/material/dialog';
import { PageEvent } from '@angular/material/paginator';
import { MaterialModule } from '../../../shared/material.module';
import { ROLE_LABELS, Role, User } from '../../../shared/models/api.models';
import { UserService } from '../user.service';

@Component({
  selector: 'app-user-form-dialog',
  standalone: true,
  imports: [MaterialModule, ReactiveFormsModule],
  template: `
    <h2 mat-dialog-title>{{ data ? 'Editar usuário' : 'Novo usuário' }}</h2>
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
          <mat-label>Perfil</mat-label>
          <mat-select formControlName="role">
            @for (role of roles; track role) {
              <mat-option [value]="role">{{ ROLE_LABELS[role] }}</mat-option>
            }
          </mat-select>
        </mat-form-field>
        <mat-form-field appearance="outline" class="full-width">
          <mat-label>{{ data ? 'Nova senha (opcional)' : 'Senha' }}</mat-label>
          <input matInput type="password" formControlName="password" />
          @if (form.controls.password.hasError('minlength')) {
            <mat-error>A senha deve ter pelo menos 8 caracteres.</mat-error>
          }
        </mat-form-field>
      </form>
    </mat-dialog-content>
    <mat-dialog-actions align="end">
      <button mat-button (click)="cancel()">Cancelar</button>
      <button mat-raised-button color="primary" [disabled]="form.invalid" (click)="save()">Salvar</button>
    </mat-dialog-actions>
  `,
  styles: `
    .dialog-form { display: flex; flex-direction: column; gap: 4px; min-width: 400px; }
    @media (max-width: 600px) { .dialog-form { min-width: 0; } }
  `,
})
export class UserFormDialogComponent {
  readonly fb = inject(FormBuilder);
  private readonly dialogRef = inject(MatDialogRef<UserFormDialogComponent>);

  readonly data: Partial<User> | null = (this.dialogRef._containerInstance?._config?.data as Partial<User> | null) ?? null;

  readonly ROLE_LABELS = ROLE_LABELS;
  readonly roles = Object.keys(ROLE_LABELS) as Role[];

  readonly form = this.fb.nonNullable.group({
    name: ['', [Validators.required, Validators.minLength(3)]],
    email: ['', [Validators.required, Validators.email]],
    role: ['analyst' as Role, [Validators.required]],
    password: ['', [this.data ? Validators.minLength(8) : Validators.required, Validators.minLength(8)]],
  });

  constructor() {
    if (this.data) {
      this.form.patchValue({
        name: this.data.name ?? '',
        email: this.data.email ?? '',
        role: this.data.role ?? 'analyst',
        password: '',
      });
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
      role: raw.role,
    };
    if (!this.data || raw.password) {
      payload['password'] = raw.password;
    }
    this.dialogRef.close(payload);
  }
}

@Component({
  selector: 'app-user-list',
  standalone: true,
  imports: [MaterialModule],
  template: `
    <div class="container">
      <div class="page-header">
        <h1>Usuários</h1>
        <button mat-raised-button color="primary" (click)="openCreate()">
          <mat-icon>add</mat-icon> Novo usuário
        </button>
      </div>

      <mat-card>
        <mat-card-content>
          <mat-form-field appearance="outline">
            <mat-label>Perfil</mat-label>
            <mat-select [value]="roleFilter()" (selectionChange)="setRole($event.value)">
              <mat-option value="">Todos</mat-option>
              @for (role of roles; track role) {
                <mat-option [value]="role">{{ ROLE_LABELS[role] }}</mat-option>
              }
            </mat-select>
          </mat-form-field>

          <div class="table-scroll">
          <table mat-table [dataSource]="users()" class="full-width" style="margin-top: 12px">
            <ng-container matColumnDef="name">
              <th mat-header-cell *matHeaderCellDef>Nome</th>
              <td mat-cell *matCellDef="let u">{{ u.name }}</td>
            </ng-container>
            <ng-container matColumnDef="email">
              <th mat-header-cell *matHeaderCellDef>E-mail</th>
              <td mat-cell *matCellDef="let u">{{ u.email }}</td>
            </ng-container>
            <ng-container matColumnDef="role">
              <th mat-header-cell *matHeaderCellDef>Perfil</th>
              <td mat-cell *matCellDef="let u">{{ u.role_label }}</td>
            </ng-container>
            <ng-container matColumnDef="status">
              <th mat-header-cell *matHeaderCellDef>Status</th>
              <td mat-cell *matCellDef="let u">
                <span [class.inactive]="!u.is_active">{{ u.is_active ? 'Ativo' : 'Inativo' }}</span>
              </td>
            </ng-container>
            <ng-container matColumnDef="actions">
              <th mat-header-cell *matHeaderCellDef></th>
              <td mat-cell *matCellDef="let u">
                <button mat-icon-button (click)="openEdit(u)"><mat-icon>edit</mat-icon></button>
                @if (u.is_active) {
                  <button mat-icon-button (click)="deactivate(u)" matTooltip="Desativar" [attr.aria-label]="'Desativar ' + u.name">
                    <mat-icon>person_off</mat-icon>
                  </button>
                } @else {
                  <button mat-icon-button (click)="activate(u)" matTooltip="Reativar" [attr.aria-label]="'Reativar ' + u.name">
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
  styles: `
    .inactive { color: #b91c1c; }
  `,
})
export class UserListComponent {
  private readonly dialog = inject(MatDialog);
  private readonly usersSvc = inject(UserService);

  readonly ROLE_LABELS = ROLE_LABELS;
  readonly roles = Object.keys(ROLE_LABELS) as Role[];
  readonly roleFilter = signal('');

  readonly columns = ['name', 'email', 'role', 'status', 'actions'];
  readonly users = signal<User[]>([]);
  readonly total = signal(0);
  readonly perPage = signal(20);
  readonly pageIndex = signal(0);

  constructor() {
    this.load();
  }

  private load(page = this.pageIndex() + 1): void {
    this.usersSvc.search(this.roleFilter(), page, this.perPage()).subscribe((res) => {
      this.users.set(res.data);
      this.total.set(res.meta.total);
      this.pageIndex.set(res.meta.page - 1);
    });
  }

  setRole(role: string): void {
    this.roleFilter.set(role);
    this.load(1);
  }

  onPage(event: PageEvent): void {
    this.perPage.set(event.pageSize);
    this.load(event.pageIndex + 1);
  }

  openCreate(): void {
    this.dialog
      .open(UserFormDialogComponent, { width: '460px', data: null })
      .afterClosed()
      .subscribe((payload?: Record<string, unknown>) => {
        if (payload) {
          this.usersSvc.create(payload as never).subscribe(() => this.load());
        }
      });
  }

  openEdit(user: User): void {
    this.dialog
      .open(UserFormDialogComponent, { width: '460px', data: user })
      .afterClosed()
      .subscribe((payload?: Record<string, unknown>) => {
        if (payload) {
          this.usersSvc.update(user.id, payload as never).subscribe(() => this.load());
        }
      });
  }

  deactivate(user: User): void {
    if (!confirm(`Desativar ${user.name}? A pessoa perde o acesso imediatamente.`)) {
      return;
    }
    this.usersSvc.deactivate(user.id).subscribe(() => this.load());
  }

  activate(user: User): void {
    if (!confirm(`Reativar ${user.name}? A pessoa volta a entrar com a senha que tinha.`)) {
      return;
    }
    this.usersSvc.activate(user.id).subscribe(() => this.load());
  }
}