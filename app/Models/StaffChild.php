<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StaffChild extends Model
{
    use HasFactory;

    protected $fillable = [
        'staff_id',
        'child_no',
        'full_name',
        'date_of_birth',
        'sex',
        'working_education_status',
        'marital_status',
    ];

    protected $casts = [
        'date_of_birth' => 'date',
    ];

    public function staff()
    {
        return $this->belongsTo(Staff::class);
    }
}
