<?php

declare(strict_types=1);

namespace App\Modules\User\Domain;

/**
 * Perfis de acesso do sistema.
 */
enum UserRole: string
{
    case ADMIN = 'admin';
    case ANALYST = 'analyst';
    case CUSTOMER = 'customer';

    public function isAdmin(): bool
    {
        return $this === self::ADMIN;
    }

    public function isAnalyst(): bool
    {
        return $this === self::ANALYST;
    }

    public function isCustomer(): bool
    {
        return $this === self::CUSTOMER;
    }

    public function label(): string
    {
        return match ($this) {
            self::ADMIN    => 'Administrador',
            self::ANALYST  => 'Analista',
            self::CUSTOMER => 'Cliente',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(static fn (self $role): string => $role->value, self::cases());
    }
}