<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'email', 'topic', 'message', 'ip_hash', 'status'])]
class ContactMessage extends Model
{

}
