<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdminCode extends Model
{
    protected $fillable = ['code'];

    protected $hidden = ['code'];

    protected $casts = ['code' => 'hashed'];
}
