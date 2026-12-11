<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CatalogLeadDownload extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'catalog_key',
        'name',
        'email',
        'company',
        'phone',
        'source',
    ];
}
