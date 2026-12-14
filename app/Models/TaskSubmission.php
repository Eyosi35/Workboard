<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class TaskSubmission extends Model
{
    use HasUuids, HasFactory;

    protected $fillable = [
        'task_id',
        'submitted_by',
        'file_path',
        'description',
    ];

    public function task(){
        return $this->belongsTo(Task::class);
    }

    public function submitter(){
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function reviews(){
        return $this->hasMany(TaskReview::class, 'task_submission_id');
    }
    
}