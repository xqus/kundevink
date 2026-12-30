<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SavedView extends Model
{
    protected $fillable = ['site_id', 'name', 'query'];

    protected function casts(): array
    {
        return ['query' => 'array'];
    }
}
