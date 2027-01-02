<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Someone who wants an account while registration is closed. Deleted when they get one, as the privacy page says. */
class WaitingListEntry extends Model
{
    protected $table = 'waiting_list';

    protected $fillable = ['email', 'website'];
}
