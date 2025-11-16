<?php

declare(strict_types=1);

namespace Salahmyn\Terminatable\Tests\Models;

use Illuminate\Database\Eloquent\Model;
use Salahmyn\Terminatable\Terminatable;

class Subscription extends Model
{
    use Terminatable;

    protected $guarded = [];

    public $timestamps = false;
}
