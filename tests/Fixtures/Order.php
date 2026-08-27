<?php

declare(strict_types=1);

namespace AnujJain\EloquentAgent\Tests\Fixtures;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $table = 'orders';

    protected $guarded = [];

    /**
     * Hidden on the model itself. The registry must honour this without the
     * column also being listed in the package config.
     */
    protected $hidden = ['customer_email'];
}
