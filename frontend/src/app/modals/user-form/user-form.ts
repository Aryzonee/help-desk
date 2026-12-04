import { Component, inject, signal } from '@angular/core';
import { FormBuilder, ReactiveFormsModule, Validators } from '@angular/forms';
import { MAT_DIALOG_DATA, MatDialogRef } from '@angular/material/dialog';
import { MaterialModule } from '../../shared/material.module';
import { ROLE_LABELS, Role, User } from '../../shared/models/api.models';
import { UserPayload, UserService } from '../../services/api/user-service';

@Component({
  selector: 'app-user-form-dialog',
  standalone: true,
  imports: [MaterialModule, ReactiveFormsModule],
  templateUrl: './user-form.html',
  styleUrl: './user-form.scss',
})
export class UserFormDialogComponent {
  readonly fb = inject(FormBuilder);
  private readonly dialogRef = inject(MatDialogRef<UserFormDialogComponent>);

  private readonly usersSvc = inject(UserService);
  readonly data = inject<User | null>(MAT_DIALOG_DATA);
  readonly saving = signal(false);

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
    if (this.form.invalid || this.saving()) {
      return;
    }
    const raw = this.form.getRawValue();
    const payload: UserPayload = {
      name: raw.name,
      email: raw.email,
      role: raw.role,
    };
    if (!this.data || raw.password) {
      payload.password = raw.password;
    }
    this.saving.set(true);
    const request = this.data ? this.usersSvc.update(this.data.id, payload) : this.usersSvc.create(payload);
    request.subscribe({
      next: () => this.dialogRef.close(true),
      error: () => this.saving.set(false),
    });
  }
}
