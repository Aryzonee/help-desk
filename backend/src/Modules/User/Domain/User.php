<?php

declare(strict_types=1);

namespace App\Modules\User\Domain;

use App\ApplicationBase\Exceptions\DomainException;

/**
 * Entidade de domínio: Usuário do sistema.
 */
final class User
{
    private function __construct(
        private readonly int $id,
        private string $name,
        private string $email,
        private string $passwordHash,
        private UserRole $role,
        private readonly bool $isActive,
        private readonly \DateTimeImmutable $createdAt,
    ) {
    }

    /** Cria um novo usuário (persistência por vir). */
    public static function create(string $name, string $email, string $passwordHash, UserRole $role): self
    {
        if ($name === '' || $email === '') {
            throw new DomainException('Nome e e-mail são obrigatórios.');
        }

        return new self(0, $name, $email, $passwordHash, $role, true, new \DateTimeImmutable());
    }

    /** @param array<string, mixed> $state */
    public static function fromState(array $state): self
    {
        return new self(
            (int) $state['id'],
            (string) $state['name'],
            (string) $state['email'],
            (string) $state['password_hash'],
            UserRole::from((string) $state['role']),
            (bool) $state['is_active'],
            new \DateTimeImmutable((string) $state['created_at']),
        );
    }

    public function rename(string $name): void
    {
        $this->name = $name;
    }

    public function changeEmail(string $email): void
    {
        if ($this->email !== $email && $email === '') {
            throw new DomainException('E-mail não pode ser vazio.');
        }
        $this->email = $email;
    }

    public function changeRole(UserRole $role): void
    {
        $this->role = $role;
    }

    public function changePasswordHash(string $passwordHash): void
    {
        $this->passwordHash = $passwordHash;
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function getPasswordHash(): string
    {
        return $this->passwordHash;
    }

    public function getRole(): UserRole
    {
        return $this->role;
    }

    public function isActive(): bool
    {
        return $this->isActive;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'id'         => $this->id,
            'name'       => $this->name,
            'email'      => $this->email,
            'role'       => $this->role->value,
            'role_label' => $this->role->label(),
            'is_active'  => $this->isActive,
            'created_at' => $this->createdAt->format('Y-m-d H:i:s'),
        ];
    }
}