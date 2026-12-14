<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IdeaSubmission extends Model
{
    public const STATUSES = ['new', 'in_progress', 'replied', 'closed', 'spam'];

    protected $guarded = ['id'];

    public function handler()
    {
        return $this->belongsTo(User::class, 'handled_by');
    }
}
