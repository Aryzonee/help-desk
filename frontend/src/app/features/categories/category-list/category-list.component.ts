import { Component, inject, signal } from '@angular/core';
import { FormBuilder, ReactiveFormsModule, Validators } from '@angular/forms';
import { MAT_DIALOG_DATA, MatDialog, MatDialogRef } from '@angular/material/dialog';
import { MaterialModule } from '../../../shared/material.module';
import { Category } from '../../../shared/models/api.models';
import { CategoryPayload, CategoryService } from '../category.service';

@Component({
  selector: 'app-category-form-dialog',
  standalone: true,
  imports: [MaterialModule, ReactiveFormsModule],
  template: `
    <h2 mat-dialog-title>{{ category ? 'Editar categoria' : 'Nova categoria' }}</h2>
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
        <mat-form-field appearance="outline" class="full-width">
          <mat-label>Categoria pai</mat-label>
          <mat-select formControlName="parent_id">
            <mat-option [value]="null">Nenhuma (categoria principal)</mat-option>
            @for (p of parentOptions; track p.id) {
              <mat-option [value]="p.id">{{ p.name }}</mat-option>
            }
          </mat-select>
          @if (category) {
            <mat-hint>A categoria pai não pode ser alterada.</mat-hint>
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
    .dialog-form { display: flex; flex-direction: column; gap: 4px; min-width: 380px; }
    @media (max-width: 600px) { .dialog-form { min-width: 0; } }
  `,
})
export class CategoryFormDialogComponent {
  readonly fb = inject(FormBuilder);
  private readonly dialogRef = inject(MatDialogRef<CategoryFormDialogComponent>);

  private readonly data = inject<{ category: Category | null; categories: Category[] }>(MAT_DIALOG_DATA);
  readonly category = this.data.category;
  // dois níveis: só categorias principais podem ser pai (e nunca a própria)
  // na edição o pai atual aparece mesmo inativo (o campo fica travado)
  readonly parentOptions = this.data.categories.filter(
    (c) => c.parent_id === null && c.id !== this.category?.id && (c.is_active || c.id === this.category?.parent_id),
  );

  readonly form = this.fb.nonNullable.group({
    name: ['', [Validators.required, Validators.minLength(2)]],
    description: [''],
    parent_id: [null as number | null],
  });

  constructor() {
    if (this.category) {
      this.form.patchValue({
        name: this.category.name,
        description: this.category.description ?? '',
        parent_id: this.category.parent_id,
      });
      // a API só define o pai na criação
      this.form.controls.parent_id.disable();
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
      ...(this.category ? {} : { parent_id: raw.parent_id }),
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
          <div class="table-scroll">
          <table mat-table [dataSource]="categories()" class="full-width">
            <ng-container matColumnDef="name">
              <th mat-header-cell *matHeaderCellDef>Nome</th>
              <td mat-cell *matCellDef="let c">
                @if (c.parent_id) {
                  <span class="child">↳ {{ c.name }}</span>
                } @else {
                  <strong>{{ c.name }}</strong>
                }
              </td>
            </ng-container>
            <ng-container matColumnDef="description">
              <th mat-header-cell *matHeaderCellDef>Descrição</th>
              <td mat-cell *matCellDef="let c">{{ c.description ?? '—' }}</td>
            </ng-container>
            <ng-container matColumnDef="status">
              <th mat-header-cell *matHeaderCellDef>Status</th>
              <td mat-cell *matCellDef="let c">{{ c.is_active ? 'Ativa' : 'Inativa' }}</td>
            </ng-container>
            <ng-container matColumnDef="actions">
              <th mat-header-cell *matHeaderCellDef></th>
              <td mat-cell *matCellDef="let c">
                <button mat-icon-button (click)="openEdit(c)" [attr.aria-label]="'Editar ' + c.name"><mat-icon>edit</mat-icon></button>
                @if (c.is_active) {
                  <button mat-icon-button (click)="deactivate(c)" matTooltip="Desativar" [attr.aria-label]="'Desativar ' + c.name">
                    <mat-icon>block</mat-icon>
                  </button>
                } @else {
                  <button mat-icon-button (click)="activate(c)" matTooltip="Reativar" [attr.aria-label]="'Reativar ' + c.name">
                    <mat-icon>check_circle</mat-icon>
                  </button>
                }
              </td>
            </ng-container>

            <tr mat-header-row *matHeaderRowDef="columns"></tr>
            <tr mat-row *matRowDef="let row; columns: columns"></tr>
          </table>
          </div>
        </mat-card-content>
      </mat-card>
    </div>
  `,
  styles: `
    .child { padding-left: 24px; color: #555; }
  `,
})
export class CategoryListComponent {
  private readonly dialog = inject(MatDialog);
  private readonly categoriesSvc = inject(CategoryService);

  readonly columns = ['name', 'description', 'status', 'actions'];
  readonly categories = signal<Category[]>([]);

  constructor() {
    this.load();
  }

  private load(): void {
    this.categoriesSvc.search('', 1, 100).subscribe((res) => this.categories.set(this.asTree(res.data)));
  }

  /** Cada categoria principal seguida das suas subcategorias; filhas sem pai na lista vão ao fim. */
  private asTree(all: Category[]): Category[] {
    const roots = all.filter((c) => c.parent_id === null);
    const ordered = roots.flatMap((r) => [r, ...all.filter((c) => c.parent_id === r.id)]);
    return [...ordered, ...all.filter((c) => !ordered.includes(c))];
  }

  openCreate(): void {
    this.dialog
      .open(CategoryFormDialogComponent, { width: '440px', data: { category: null, categories: this.categories() } })
      .afterClosed()
      .subscribe((payload?: CategoryPayload) => {
        if (payload) {
          this.categoriesSvc.create(payload).subscribe(() => this.load());
        }
      });
  }

  openEdit(category: Category): void {
    this.dialog
      .open(CategoryFormDialogComponent, { width: '440px', data: { category, categories: this.categories() } })
      .afterClosed()
      .subscribe((payload?: CategoryPayload) => {
        if (payload) {
          this.categoriesSvc.update(category.id, payload).subscribe(() => this.load());
        }
      });
  }

  deactivate(category: Category): void {
    const children = this.categories().filter((c) => c.parent_id === category.id && c.is_active).length;
    const sub =
      children === 1 ? ' A subcategoria dela também será desativada.'
      : children > 1 ? ` As ${children} subcategorias dela também serão desativadas.`
      : '';
    if (!confirm(`Desativar a categoria ${category.name}? Ela deixa de aparecer em chamados novos; os chamados antigos não mudam.${sub}`)) {
      return;
    }
    this.categoriesSvc.deactivate(category.id).subscribe(() => this.load());
  }

  activate(category: Category): void {
    if (!confirm(`Reativar a categoria ${category.name}?`)) {
      return;
    }
    // erro (ex.: pai inativo) é exibido pelo interceptor
    this.categoriesSvc.activate(category.id).subscribe(() => this.load());
  }
}