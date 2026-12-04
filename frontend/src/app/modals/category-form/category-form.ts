import { Component, inject, signal } from '@angular/core';
import { FormBuilder, ReactiveFormsModule, Validators } from '@angular/forms';
import { MAT_DIALOG_DATA, MatDialogRef } from '@angular/material/dialog';
import { MaterialModule } from '../../shared/material.module';
import { Category } from '../../shared/models/api.models';
import { CategoryService } from '../../services/api/category-service';

@Component({
  selector: 'app-category-form-dialog',
  standalone: true,
  imports: [MaterialModule, ReactiveFormsModule],
  templateUrl: './category-form.html',
  styleUrl: './category-form.scss',
})
export class CategoryFormDialogComponent {
  readonly fb = inject(FormBuilder);
  private readonly dialogRef = inject(MatDialogRef<CategoryFormDialogComponent>);
  private readonly categoriesSvc = inject(CategoryService);
  readonly saving = signal(false);

  private readonly data = inject<{ category: Category | null; categories: Category[] }>(MAT_DIALOG_DATA);
  readonly category = this.data.category;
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
      this.form.controls.parent_id.disable();
    }
  }

  cancel(): void {
    this.dialogRef.close();
  }

  save(): void {
    if (this.form.invalid || this.saving()) {
      return;
    }
    const raw = this.form.getRawValue();
    const payload = {
      name: raw.name,
      description: raw.description || null,
      ...(this.category ? {} : { parent_id: raw.parent_id }),
    };
    this.saving.set(true);
    const request = this.category ? this.categoriesSvc.update(this.category.id, payload) : this.categoriesSvc.create(payload);
    request.subscribe({
      next: () => this.dialogRef.close(true),
      error: () => this.saving.set(false),
    });
  }
}
