import { Component, inject, signal } from '@angular/core';
import { FormBuilder, ReactiveFormsModule, Validators } from '@angular/forms';
import { MAT_DIALOG_DATA, MatDialogRef } from '@angular/material/dialog';
import { MaterialModule } from '../../shared/material.module';
import { Customer } from '../../shared/models/api.models';
import { CustomerPayload, CustomerService } from '../../services/api/customer-service';

@Component({
  selector: 'app-customer-form-dialog',
  standalone: true,
  imports: [MaterialModule, ReactiveFormsModule],
  templateUrl: './customer-form.html',
  styleUrl: './customer-form.scss',
})
export class CustomerFormDialogComponent {
  readonly fb = inject(FormBuilder);
  private readonly dialogRef = inject(MatDialogRef<CustomerFormDialogComponent>);

  private readonly customersSvc = inject(CustomerService);
  readonly data = inject<Customer | null>(MAT_DIALOG_DATA);
  readonly saving = signal(false);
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
    if (this.form.invalid || this.saving()) {
      return;
    }
    const raw = this.form.getRawValue();
    const payload: CustomerPayload = {
      name: raw.name,
      email: raw.email,
      phone: raw.phone || null,
    };
    if (!this.editing) {
      payload.document = raw.document.replace(/\D/g, '');
      if (raw.password) {
        payload.password = raw.password;
      }
    }
    this.saving.set(true);
    const request = this.data ? this.customersSvc.update(this.data.id, payload) : this.customersSvc.create(payload);
    request.subscribe({
      next: () => this.dialogRef.close(true),
      error: () => this.saving.set(false),
    });
  }
}
