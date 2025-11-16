<?php

declare(strict_types=1);

use Salahmyn\Terminatable\Exception\FieldsNotDefinedException;

describe('FieldsNotDefinedException', function () {
    it('can be instantiated with default message', function () {
        $exception = new FieldsNotDefinedException();

        expect($exception)->toBeInstanceOf(FieldsNotDefinedException::class);
        expect($exception->getMessage())->toBe('Required date fields are not defined on the model.');
        expect($exception->getCode())->toBe(0);
    });

    it('can be instantiated with custom message', function () {
        $exception = new FieldsNotDefinedException('Custom error message');

        expect($exception->getMessage())->toBe('Custom error message');
    });

    it('can be instantiated with custom code', function () {
        $exception = new FieldsNotDefinedException('Custom message', 123);

        expect($exception->getCode())->toBe(123);
    });

    it('can be instantiated with previous exception', function () {
        $previous = new Exception('Previous exception');
        $exception = new FieldsNotDefinedException('Custom message', 0, $previous);

        expect($exception->getPrevious())->toBe($previous);
    });

    it('creates exception for single field', function () {
        $exception = FieldsNotDefinedException::forField('started_at');

        expect($exception)->toBeInstanceOf(FieldsNotDefinedException::class);
        expect($exception->getMessage())->toBe("The field 'started_at' is not defined on the model.");
    });

    it('creates exception for multiple fields', function () {
        $exception = FieldsNotDefinedException::forFields(['started_at', 'ended_at']);

        expect($exception)->toBeInstanceOf(FieldsNotDefinedException::class);
        expect($exception->getMessage())->toBe("The following fields are not defined on the model: 'started_at', 'ended_at'");
    });

    it('formats field names correctly in forFields', function () {
        $exception = FieldsNotDefinedException::forFields(['field1', 'field2', 'field3']);

        expect($exception->getMessage())->toContain("'field1'");
        expect($exception->getMessage())->toContain("'field2'");
        expect($exception->getMessage())->toContain("'field3'");
    });

    it('is throwable', function () {
        expect(function () {
            throw new FieldsNotDefinedException('Test exception');
        })->toThrow(FieldsNotDefinedException::class, 'Test exception');
    });

    it('static forField method is throwable', function () {
        expect(function () {
            throw FieldsNotDefinedException::forField('test_field');
        })->toThrow(FieldsNotDefinedException::class);
    });

    it('static forFields method is throwable', function () {
        expect(function () {
            throw FieldsNotDefinedException::forFields(['field1', 'field2']);
        })->toThrow(FieldsNotDefinedException::class);
    });

    it('extends base Exception class', function () {
        $exception = new FieldsNotDefinedException();

        expect($exception)->toBeInstanceOf(Exception::class);
    });
});
