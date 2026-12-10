<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Project extends Model
{
    use HasUuids, HasFactory;

   protected $fillable = [
        'organization_id',
        'name',
        'description',
        'created_by',
        'status'
   ];

   public function organization(){
        return $this->belongsTo(Organization::class);
   }

   public function creator(){
        return $this->belongsTo(User::class, 'created_by');
   }

   public function users(){
        return $this->belongsToMany(User::class)
            ->withPivot('id', 'joined_at')
            ->withTimestamps();
     }

     public function tasks(){
          return $this->hasMany(Task::class);
     }
}
