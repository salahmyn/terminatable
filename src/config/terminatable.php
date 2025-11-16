<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Default Field Names
    |--------------------------------------------------------------------------
    |
    | These are the default field names used for the start and end dates
    | when using the Terminatable trait. You can override these on a
    | per-model basis by defining the following properties:
    | - $starting_date_field
    | - $ending_date_field
    |
    */

    'starting_field' => 'started_at',
    'ending_field' => 'ended_at',

    /*
    |--------------------------------------------------------------------------
    | Automatic Date Casting
    |--------------------------------------------------------------------------
    |
    | When enabled, the Terminatable trait will automatically cast the
    | start and end date fields to datetime objects.
    |
    */

    'auto_cast_dates' => true,

    /*
    |--------------------------------------------------------------------------
    | Global Scopes
    |--------------------------------------------------------------------------
    |
    | When enabled, models using the Terminatable trait will automatically
    | exclude archived records by default (similar to soft deletes).
    | You can disable this on a per-model basis or use withArchived() scope.
    |
    */

    'exclude_archived_by_default' => false,
];
