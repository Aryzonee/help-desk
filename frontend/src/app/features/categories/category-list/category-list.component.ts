import { Component, inject, signal } from '@angular/core';
import { FormBuilder, ReactiveFormsModule, Validators } from '@angular/forms';
import { MatDialog, MatDialogRef } from '@angular/material/dialog';
import { MaterialModule } from '../../../shared/material.module';
import { Category } from '../../../shared/models/api.models';
import { CategoryService } from '../category.service';

@Component({
  selector: 'app-category-form-dialog',
  standalone: true,
  imports: [MaterialModule, ReactiveFormsModule],
  template: `
    <h2 mat-dialog-title>{{ data ? 'Editar categoria' : 'Nova categoria' }}</h2>
    <mat-dialog-content>
      <form [formGroup]="form" class="dialog-form">
        <mat-form-field appearance="outline" class="full-width">
          <mat-label>Nome</mat-label>
          <input matInput formControlName="name" maxlength="100" />
        </mat-form-field>
        <mat-form-field appearance="outline" class="full-width">
          <mat-label>Descrição</mat-label>
          <input matInput formControlName="description" maxlength="255" />
        </mat-form-field>
      </form>
    </mat-dialog-content>
    <mat-dialog-actions align="end">
      <button mat-button (click)="cancel()">Cancelar</button>
      <button mat-raised-button color="primary" [disabled]="form.invalid" (click)="save()">Salvar</button>
    </mat-dialog-actions>
  `,
  styles: `
    .dialog-form { display: flex; flex-direction: column; gap: 4px; min-width: 380px; }
  `,
})
export class CategoryFormDialogComponent {
  readonly fb = inject(FormBuilder);
  private readonly dialogRef = inject(MatDialogRef<CategoryFormDialogComponent>);

  readonly data: Partial<Category> | null = (this.dialogRef._containerInstance?._config?.data as Partial<Category> | null) ?? null;

  readonly form = this.fb.nonNullable.group({
    name: ['', [Validators.required, Validators.minLength(2)]],
    description: [''],
  });

  constructor() {
    if (this.data) {
      this.form.patchValue({
        name: this.data.name ?? '',
        description: this.data.description ?? '',
      });
    }
  }

  cancel(): void {
    this.dialogRef.close();
  }

  save(): void {
    const raw = this.form.getRawValue();
    this.dialogRef.close({
      name: raw.name,
      description: raw.description || null,
    });
  }
}

@Component({
  selector: 'app-category-list',
  standalone: true,
  imports: [MaterialModule],
  template: `
    <div class="container">
      <div class="page-header">
        <h1>Categorias</h1>
        <button mat-raised-button color="primary" (click)="openCreate()">
          <mat-icon>add</mat-icon> Nova categoria
        </button>
      </div>

      <mat-card>
        <mat-card-content>
          <table mat-table [dataSource]="categories()" class="full-width">
            <ng-container matColumnDef="name">
              <th mat-header-cell *matHeaderCellDef>Nome</th>
              <td mat-cell *matCellDef="let c">{{ c.name }}</td>
            </ng-container>
            <ng-container matColumnDef="description">
              <th mat-header-cell *matHeaderCellDef>Descrição</th>
              <td mat-cell *matCellDef="let c">{{ c.description ?? '—' }}</td>
            </ng-container>
            <ng-container matColumnDef="actions">
              <th mat-header-cell *matHeaderCellDef></th>
              <td mat-cell *matCellDef="let c">
                <button mat-icon-button (click)="openEdit(c)"><mat-icon>edit</mat-icon></button>
              </td>
            </ng-container>

            <tr mat-header-row *matHeaderRowDef="columns"></tr>
            <tr mat-row *matRowDef="let row; columns: columns"></tr>
          </table>
        </mat-card-content>
      </mat-card>
    </div>
  `,
})
export class CategoryListComponent {
  private readonly dialog = inject(MatDialog);
  private readonly categoriesSvc = inject(CategoryService);

  readonly columns = ['name', 'description', 'actions'];
  readonly categories = signal<Category[]>([]);

  constructor() {
    this.load();
  }

  private load(): void {
    this.categoriesSvc.search('', 1, 100).subscribe((res) => this.categories.set(res.data));
  }

  openCreate(): void {
    this.dialog
      .open(CategoryFormDialogComponent, { width: '440px', data: null })
      .afterClosed()
      .subscribe((payload?: { name: string; description: string | null }) => {
        if (payload) {
          this.categoriesSvc.create(payload).subscribe(() => this.load());
        }
      });
  }

  openEdit(category: Category): void {
    this.dialog
      .open(CategoryFormDialogComponent, { width: '440px', data: category })
      .afterClosed()
      .subscribe((payload?: { name: string; description: string | null }) => {
        if (payload) {
          this.categoriesSvc.update(category.id, payload).subscribe(() => this.load());
        }
      });
  }
}