<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Message extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['session_id', 'user_id', 'role', 'content', 'input_type'];
}
