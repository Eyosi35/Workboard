<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasFactory, Notifiable, HasUuids, HasApiTokens;

    protected $fillable = ['name', 'email', 'password', 'phone_number'];
    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function organizations(){
        return $this->belongsToMany(Organization::class)
            ->withPivot('id', 'role','joined_at')
            ->withTimestamps();
    }

    public function isAdmin(){
        return $this-> role === 'admin';
    }

    public function projects(){
        return $this->belongsToMany(Project::class)
            ->withPivot('id', 'joined_at')
            ->withTimestamps();
    }

    public function createdTasks(){
        return $this->hasMany(Task::class, 'created_by');
    }

    public function assignedTasks(){
        return $this->hasMany(Task::class, 'assigned_to');
    }

    public function taskReviews(){
        return $this->hasMany(TaskReview::class, 'reviewed_by');
    }

    public function taskActivities()
    {
        return $this->hasMany(TaskActivity::class);
    }
            
}
