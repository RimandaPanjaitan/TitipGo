<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Notification extends Model
{
    protected $fillable = ['role', 'user_email', 'title', 'message', 'is_read'];
}