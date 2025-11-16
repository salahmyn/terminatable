<?php

declare(strict_types=1);

namespace Salahmyn\Terminatable;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Date;

/**
 * Terminatable Trait
 *
 * Provides functionality for managing time-based records with start and end dates.
 * Useful for tracking historical data, versioning, and temporal database patterns.
 *
 * @property string $starting_field The field name for the start date (default: 'started_at')
 * @property string $ending_field The field name for the end date (default: 'ended_at')
 */
trait Terminatable
{
    /**
     * Get the name of the "started at" column.
     */
    public function getStartingField(): string
    {
        return $this->starting_date_field ?? 'started_at';
    }

    /**
     * Get the name of the "ended at" column.
     */
    public function getEndingField(): string
    {
        return $this->ending_date_field ?? 'ended_at';
    }

    /**
     * Initialize the trait for a model instance.
     * This is called automatically by Eloquent.
     */
    public function initializeTerminatable(): void
    {
        // Add the date fields to the model's date casting
        $this->mergeCasts([
            $this->getStartingField() => 'datetime',
            $this->getEndingField() => 'datetime',
        ]);
    }

    /**
     * Scope to get only current (active) records.
     * A record is current if:
     * - The ending field is null, OR
     * - The ending date is in the future
     */
    public function scopeCurrentRecords(Builder $query): Builder
    {
        return $query->where(function (Builder $q) {
            $q->whereNull($this->getEndingField())
                ->orWhere($this->getEndingField(), '>', Date::now());
        });
    }

    /**
     * Scope to get only archived (terminated) records.
     * A record is archived if the ending date is in the past.
     */
    public function scopeArchived(Builder $query): Builder
    {
        return $query->whereNotNull($this->getEndingField())
            ->where($this->getEndingField(), '<=', Date::now());
    }

    /**
     * Scope to get records that were active at a specific date/time.
     *
     * @param Builder $query
     * @param Carbon|string|null $date The date to check (defaults to now)
     * @return Builder
     */
    public function scopeActiveAt(Builder $query, Carbon|string|null $date = null): Builder
    {
        $date = $date ? Date::parse($date) : Date::now();

        return $query->where(function (Builder $q) use ($date) {
            $q->where($this->getStartingField(), '<=', $date)
                ->where(function (Builder $subQuery) use ($date) {
                    $subQuery->whereNull($this->getEndingField())
                        ->orWhere($this->getEndingField(), '>', $date);
                });
        });
    }

    /**
     * Get the first current (active) record for this model.
     */
    public static function current(): ?static
    {
        return static::currentRecords()->first();
    }

    /**
     * Get all archived records for this model.
     *
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public static function archive(): \Illuminate\Database\Eloquent\Collection
    {
        return static::archived()->get();
    }

    /**
     * Terminate this record at the specified date/time.
     *
     * @param Carbon|string|null $date The date to terminate at (defaults to now)
     * @return bool Whether the termination was successful
     */
    public function terminate(Carbon|string|null $date = null): bool
    {
        $endingField = $this->getEndingField();

        // Don't terminate if already terminated
        if ($this->{$endingField} !== null) {
            return false;
        }

        $this->{$endingField} = $date ? Date::parse($date) : Date::now();

        return $this->save();
    }

    /**
     * Terminate the current active record and create a new one with the given attributes.
     *
     * @param array $attributes Attributes for the new record
     * @param Carbon|string|null $terminationDate Date to terminate the current record
     * @return static The newly created record
     */
    public function terminateAndCreate(array $attributes = [], Carbon|string|null $terminationDate = null): static
    {
        $terminationDate = $terminationDate ? Date::parse($terminationDate) : Date::now();

        // Terminate the current record
        $this->terminate($terminationDate);

        // Create new record with the same starting date as the termination date
        $attributes[$this->getStartingField()] ??= $terminationDate;

        return static::create($attributes);
    }

    /**
     * Check if the record is currently active.
     */
    public function isActive(): bool
    {
        $endingField = $this->getEndingField();

        return $this->{$endingField} === null
            || $this->{$endingField}->isFuture();
    }

    /**
     * Check if the record is archived (terminated).
     */
    public function isArchived(): bool
    {
        return !$this->isActive();
    }

    /**
     * Check if the record was active at a specific date.
     *
     * @param Carbon|string|null $date The date to check (defaults to now)
     */
    public function wasActiveAt(Carbon|string|null $date = null): bool
    {
        $date = $date ? Date::parse($date) : Date::now();
        $startingField = $this->getStartingField();
        $endingField = $this->getEndingField();

        $startedBefore = $this->{$startingField} && $this->{$startingField}->lte($date);
        $notEndedOrEndedAfter = $this->{$endingField} === null
            || $this->{$endingField}->gt($date);

        return $startedBefore && $notEndedOrEndedAfter;
    }

    /**
     * Scope to exclude archived records (only current ones).
     */
    public function scopeWithoutArchived(Builder $query): Builder
    {
        return $query->currentRecords();
    }

    /**
     * Scope to include only archived records.
     */
    public function scopeOnlyArchived(Builder $query): Builder
    {
        return $query->archived();
    }
}
