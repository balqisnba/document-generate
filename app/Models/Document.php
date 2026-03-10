<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\Builder;

class Document extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'batch_id',
        'student_type'
    ];

    protected static function booted()
    {
        static::addGlobalScope('roleFilter', function(Builder $builder) {
            if (Auth::check()) {
                $role = Auth::user()->role->name;

                if ($role == "SUPER ADMIN") {
                    return;
                }

                if ($role == "UG ADMIN") {
                    $builder->where('student_type','UG');
                } elseif ($role == "UG SEPARA ADMIN") {
                    $builder->where('student_type','UG SEPARA');
                } elseif ($role == "PG ADMIN") {
                    $builder->where('student_type','PG');
                }
            }
        });
    }
}
