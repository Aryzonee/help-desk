<?php

declare(strict_types=1);

namespace App\Modules\Customer\Domain;

/**
 * Entidade de domínio: Cliente atendido pelo help desk.
 */
final class Customer
{
    private function __construct(
        private readonly int $id,
        private readonly ?int $userId,
        private string $name,
        private string $email,
        private readonly string $document,
        private ?string $phone,
        private readonly bool $isActive,
        private readonly \DateTimeImmutable $createdAt,
    ) {
    }

    public static function create(?int $userId, string $name, string $email, string $document, ?string $phone): self
    {
        return new self(
            id: 0,
            userId: $userId,
            name: $name,
            email: $email,
            document: $document,
            phone: $phone,
            isActive: true,
            createdAt: new \DateTimeImmutable(),
        );
    }

    /** @param array<string, mixed> $state */
    public static function fromState(array $state): self
    {
        return new self(
            (int) $state['id'],
            isset($state['user_id']) && $state['user_id'] !== null ? (int) $state['user_id'] : null,
            (string) $state['name'],
            (string) $state['email'],
            (string) $state['document'],
            isset($state['phone']) && $state['phone'] !== null ? (string) $state['phone'] : null,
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
        $this->email = $email;
    }

    public function changePhone(?string $phone): void
    {
        $this->phone = $phone;
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getUserId(): ?int
    {
        return $this->userId;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function getDocument(): string
    {
        return $this->document;
    }

    public function getPhone(): ?string
    {
        return $this->phone;
    }

    public function isActive(): bool
    {
        return $this->isActive;
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'id'         => $this->id,
            'user_id'    => $this->userId,
            'name'       => $this->name,
            'email'      => $this->email,
            'document'   => $this->document,
            'phone'      => $this->phone,
            'is_active'  => $this->isActive,
            'created_at' => $this->createdAt->format('Y-m-d H:i:s'),
        ];
    }
}