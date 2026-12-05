<?php

declare(strict_types=1);

namespace App\Core;

final class Validator
{
    private array $data;
    private array $rules;
    private array $errors = [];

    public function __construct(array $data, array $rules)
    {
        $this->data = $data;
        $this->rules = $rules;
    }

    public static function make(array $data, array $rules): self
    {
        $validator = new self($data, $rules);
        $validator->validate();
        return $validator;
    }

    public function passes(): bool
    {
        return empty($this->errors);
    }

    public function fails(): bool
    {
        return !$this->passes();
    }

    public function errors(): array
    {
        return $this->errors;
    }

    public function firstError(): ?string
    {
        foreach ($this->errors as $fieldErrors) {
            if (!empty($fieldErrors)) {
                return $fieldErrors[0];
            }
        }
        return null;
    }

    private function validate(): void
    {
        foreach ($this->rules as $field => $ruleSet) {
            $rules = is_array($ruleSet) ? $ruleSet : explode('|', $ruleSet);
            $value = $this->data[$field] ?? null;

            foreach ($rules as $rule) {
                $params = [];
                if (str_contains($rule, ':')) {
                    [$ruleName, $paramStr] = explode(':', $rule, 2);
                    $params = explode(',', $paramStr);
                } else {
                    $ruleName = $rule;
                }

                $this->applyRule($field, $value, $ruleName, $params);
            }
        }
    }

    private function applyRule(string $field, mixed $value, string $ruleName, array $params): void
    {
        $label = ucfirst(str_replace('_', ' ', $field));

        switch ($ruleName) {
            case 'required':
                if ($value === null || $value === '' || (is_array($value) && empty($value))) {
                    $this->addError($field, "{$label} is required.");
                }
                break;

            case 'email':
                if ($value !== null && $value !== '' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                    $this->addError($field, "{$label} must be a valid email address.");
                }
                break;

            case 'min':
                $min = (int) ($params[0] ?? 0);
                if (is_string($value)) {
                    if (mb_strlen($value) < $min) {
                        $this->addError($field, "{$label} must be at least {$min} characters.");
                    }
                } elseif (is_int($value) || is_float($value)) {
                    if ($value < $min) {
                        $this->addError($field, "{$label} must be at least {$min}.");
                    }
                } elseif (is_array($value) && count($value) < $min) {
                    $this->addError($field, "{$label} must contain at least {$min} items.");
                }
                break;

            case 'max':
                $max = (int) ($params[0] ?? 0);
                if (is_string($value)) {
                    if (mb_strlen($value) > $max) {
                        $this->addError($field, "{$label} cannot exceed {$max} characters.");
                    }
                } elseif (is_int($value) || is_float($value)) {
                    if ($value > $max) {
                        $this->addError($field, "{$label} cannot exceed {$max}.");
                    }
                } elseif (is_array($value) && count($value) > $max) {
                    $this->addError($field, "{$label} cannot contain more than {$max} items.");
                }
                break;

            case 'in':
                if ($value !== null && $value !== '' && !in_array((string) $value, $params, true)) {
                    $allowed = implode(', ', $params);
                    $this->addError($field, "{$label} must be one of: {$allowed}.");
                }
                break;

            case 'json':
                if ($value !== null && $value !== '') {
                    json_decode((string) $value);
                    if (json_last_error() !== JSON_ERROR_NONE) {
                        $this->addError($field, "{$label} must be valid JSON syntax.");
                    }
                }
                break;

            case 'url':
                if ($value !== null && $value !== '' && !filter_var($value, FILTER_VALIDATE_URL)) {
                    $this->addError($field, "{$label} must be a valid URL.");
                }
                break;

            case 'confirmed':
                $confirmField = $field . '_confirmation';
                $confirmValue = $this->data[$confirmField] ?? null;
                if ($value !== $confirmValue) {
                    $this->addError($field, "{$label} confirmation does not match.");
                }
                break;
        }
    }

    private function addError(string $field, string $message): void
    {
        $this->errors[$field][] = $message;
    }
}
