<?php

namespace App\Models\Admin;

use Illuminate\Database\Eloquent\Model;

class DocNumberCounter extends Model
{
    protected $fillable = [
        'template_id',
        'year',
        'last_number',
    ];
}
