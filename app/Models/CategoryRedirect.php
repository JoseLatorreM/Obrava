<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CategoryRedirect extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'from_slug',
        'to_slug',
    ];
}
