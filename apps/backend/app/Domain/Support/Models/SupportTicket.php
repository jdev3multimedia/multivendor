<?php

namespace App\Domain\Support\Models;

use Illuminate\Database\Eloquent\Model;

class SupportTicket extends Model
{
    protected $fillable = ['tenant_id', 'subject', 'body', 'requester_email', 'status'];
}
