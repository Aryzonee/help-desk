<?php

declare(strict_types=1);

namespace App\ApplicationBase\Validator;

use App\ApplicationBase\Exceptions\ValidationException;

/**
 * Validador fluente baseado em regras declarativas.
 *
 * $validator = new Validator($data);
 * $validator->required('email')->email('email')->minLength('password', 8);
 * if ($validator->fails()) { throw $validator->exception(); }
 */
final class Validator
{
    /** @var array<string, list<string>> */
    private array $rules = [];

    /** @var array<string, string> */
    private array $lastErrors = [];

    /** @param array<string, mixed> $data */
    public function __construct(private readonly array $data)
    {
    }

    public function required(string $field): self
    {
        $this->rules[$field][] = 'required';
        return $this;
    }

    public function optional(string $field): self
    {
        // Regra neutra: o campo só é validado se estiver presente.
        return $this;
    }

    public function string(string $field): self
    {
        $this->rules[$field][] = 'string';
        return $this;
    }

    public function email(string $field): self
    {
        $this->rules[$field][] = 'email';
        return $this;
    }

    public function minLength(string $field, int $min): self
    {
        $this->rules[$field][] = 'minLength:' . $min;
        return $this;
    }

    public function maxLength(string $field, int $max): self
    {
        $this->rules[$field][] = 'maxLength:' . $max;
        return $this;
    }

    public function integer(string $field): self
    {
        $this->rules[$field][] = 'integer';
        return $this;
    }

    public function min(string $field, int $min): self
    {
        $this->rules[$field][] = 'min:' . $min;
        return $this;
    }

    public function max(string $field, int $max): self
    {
        $this->rules[$field][] = 'max:' . $max;
        return $this;
    }

    /** @param list<string> $allowed */
    public function inArray(string $field, array $allowed): self
    {
        $this->rules[$field][] = 'in:' . implode(',', $allowed);
        return $this;
    }

    public function date(string $field): self
    {
        $this->rules[$field][] = 'date';
        return $this;
    }

    public function boolean(string $field): self
    {
        $this->rules[$field][] = 'boolean';
        return $this;
    }

    public function regex(string $field, string $pattern): self
    {
        $this->rules[$field][] = 'regex:' . base64_encode($pattern);
        return $this;
    }

    /**
     * Data de filtro vinda da URL (AAAA-MM-DD). Vazio => null; inválida (ex.: "abc", 2026-02-30) => 422.
     */
    public static function parseQueryDate(mixed $value, string $field): ?\DateTimeImmutable
    {
        if ($value === null || $value === '') {
            return null;
        }
        $date = is_string($value) ? \DateTimeImmutable::createFromFormat('!Y-m-d', $value) : false;
        if ($date === false || $date->format('Y-m-d') !== $value) {
            throw new ValidationException([$field => "O campo {$field} deve ser uma data no formato AAAA-MM-DD."]);
        }

        return $date;
    }

    public function cpfCnpj(string $field): self
    {
        $this->rules[$field][] = 'cpfCnpj';
        return $this;
    }

    /** CPF (11) ou CNPJ (14) só com dígitos, com os dois dígitos verificadores corretos. */
    public static function isValidCpfCnpj(string $doc): bool
    {
        $len = strlen($doc);
        if (!ctype_digit($doc) || ($len !== 11 && $len !== 14) || count(array_unique(str_split($doc))) === 1) {
            return false;
        }

        // CPF: pesos 10..2 e 11..2; CNPJ: 5..2,9..2 e 6..2,9..2
        $weights = $len === 11
            ? [range(10, 2), range(11, 2)]
            : [[5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2], [6, 5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2]];

        foreach ($weights as $w) {
            $n = count($w);
            $sum = 0;
            for ($i = 0; $i < $n; $i++) {
                $sum += (int) $doc[$i] * $w[$i];
            }
            $digit = $sum % 11 < 2 ? 0 : 11 - $sum % 11;
            if ((int) $doc[$n] !== $digit) {
                return false;
            }
        }

        return true;
    }

    public function fails(): bool
    {
        $this->lastErrors = [];

        foreach ($this->rules as $field => $fieldRules) {
            $value = $this->data[$field] ?? null;

            foreach ($fieldRules as $rule) {
                $error = $this->evaluate($field, $value, $rule);
                if ($error !== null) {
                    $this->lastErrors[$field] = $error;
                    // primeira falha por campo é suficiente
                    break;
                }
            }
        }

        return $this->lastErrors !== [];
    }

    /** @return array<string, string> */
    public function errors(): array
    {
        return $this->lastErrors;
    }

    public function exception(): ValidationException
    {
        return new ValidationException($this->lastErrors);
    }

    private function evaluate(string $field, mixed $value, string $rule): ?string
    {
        [$name, $param] = array_pad(explode(':', $rule, 2), 2, null);

        // Campos opcionais vazios passam por todas as regras, exceto 'required'.
        if ($name !== 'required' && $this->isEmpty($value)) {
            return null;
        }

        return match ($name) {
            'required'  => $this->isEmpty($value) ? "O campo {$field} é obrigatório." : null,
            'string'    => !is_string($value) ? "O campo {$field} deve ser texto." : null,
            'email'     => !filter_var($value, FILTER_VALIDATE_EMAIL) ? "O campo {$field} deve ser um e-mail válido." : null,
            'minLength' => mb_strlen((string) $value) < (int) $param ? "O campo {$field} deve ter pelo menos {$param} caracteres." : null,
            'maxLength' => mb_strlen((string) $value) > (int) $param ? "O campo {$field} deve ter no máximo {$param} caracteres." : null,
            'integer'   => filter_var($value, FILTER_VALIDATE_INT) === false ? "O campo {$field} deve ser um número inteiro." : null,
            'min'       => (int) $value < (int) $param ? "O campo {$field} deve ser maior ou igual a {$param}." : null,
            'max'       => (int) $value > (int) $param ? "O campo {$field} deve ser menor ou igual a {$param}." : null,
            'in'        => !in_array($value, explode(',', (string) $param), true) ? "O campo {$field} possui um valor inválido." : null,
            'date'      => strtotime((string) $value) === false ? "O campo {$field} deve ser uma data válida." : null,
            'boolean'   => !in_array($value, [true, false, 1, 0, '1', '0', 'true', 'false'], true) ? "O campo {$field} deve ser booleano." : null,
            'cpfCnpj'   => !self::isValidCpfCnpj((string) $value) ? "O campo {$field} deve ser um CPF ou CNPJ válido." : null,
            'regex'     => preg_match((string) base64_decode((string) $param), (string) $value) !== 1 ? "O campo {$field} está em um formato inválido." : null,
            default     => null,
        };
    }

    private function isEmpty(mixed $value): bool
    {
        return $value === null || $value === '';
    }
}