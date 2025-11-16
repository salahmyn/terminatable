<?php

declare(strict_types=1);

namespace Salahmyn\Terminatable\Tests\Models;

use Illuminate\Database\Eloquent\Model;
use Salahmyn\Terminatable\Terminatable;

class Position extends Model
{
    use Terminatable;

    protected $guarded = [];

    public $timestamps = false;

    protected $starting_date_field = 'effective_from';
    protected $ending_date_field = 'effective_until';
}
