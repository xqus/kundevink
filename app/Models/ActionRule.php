<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ActionRule extends Model
{
    public $timestamps = false;

    protected $fillable = ['site_id', 'name', 'is_lead'];

    protected function casts(): array
    {
        return ['is_lead' => 'boolean'];
    }
}
