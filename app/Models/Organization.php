<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Organization extends Model
{
    /** @use HasFactory<\Database\Factories\OrganizationFactory> */
    use HasFactory, HasUuids;

    protected $fillable = ['name', 'created_by', 'organization_email'];

    public function users(){
        return $this->belongsToMany(User::class)
            ->withPivot('id', 'role','joined_at')
            ->withTimestamps();
    }

    public function creator(){
        return $this->belongsTo(User::class, 'created_by');
    }

    public function projects(){
        return $this->hasMany(Project::class);
    }
}
