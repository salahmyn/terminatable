<?php

declare(strict_types=1);

namespace Salahmyn\Terminatable\Exception;

use Exception;

/**
 * Exception thrown when required date fields are not defined on a model.
 */
class FieldsNotDefinedException extends Exception
{
    /**
     * Create a new exception instance.
     */
    public function __construct(string $message = 'Required date fields are not defined on the model.', int $code = 0, ?Exception $previous = null)
    {
        parent::__construct($message, $code, $previous);
    }

    /**
     * Create exception for a specific field.
     */
    public static function forField(string $fieldName): self
    {
        return new self("The field '{$fieldName}' is not defined on the model.");
    }

    /**
     * Create exception for multiple fields.
     *
     * @param array<string> $fieldNames
     */
    public static function forFields(array $fieldNames): self
    {
        $fields = implode(', ', array_map(fn($field) => "'{$field}'", $fieldNames));
        return new self("The following fields are not defined on the model: {$fields}");
    }
}
