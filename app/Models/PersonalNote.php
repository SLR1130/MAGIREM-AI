<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PersonalNote extends Model
{
    protected $fillable = ['user_id', 'title', 'content', 'source_entry_id'];
}
