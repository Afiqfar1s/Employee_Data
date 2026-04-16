<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Staff extends Model
{
    use HasFactory;

    protected $table = 'staff';

    protected $fillable = [
        'no', 'staff_no', 'name', 'nric', 'date_of_birth', 'place_of_birth',
        'permanent_address', 'current_address', 'mailing_address',
        'phone_mobile', 'phone_home', 'email_work', 'email_personal',
        'sex', 'race', 'nationality', 'religion',
        'emergency_name', 'emergency_relationship', 'emergency_phone_mobile',
        'emergency_phone_home', 'emergency_address',
        'bank_name', 'bank_branch', 'account_no',
        'kwsp_no', 'kwsp_employee_contribution', 'income_tax_no', 'socso_no',
        'passport_no', 'passport_expired_date', 'employment_pass_no', 'employment_pass_expired_date',
        'division', 'department', 'position', 'job_status',
        'hire_date_mtsb', 'hire_date_msb', 'confirmation_of_appointment', 'end_duty',
        'marital_status', 'spouse_name', 'spouse_nationality', 'spouse_working', 'spouse_ic_no', 'spouse_income_tax_no',
        'total_children', 'total_children_below_18', 'total_children_above_18',
        'father_name', 'mother_name',
        'qualification_level', 'course_name', 'institution_name', 'graduation_year', 'cgpa',
        'declaration_correct',
    ];

    protected $casts = [
        'date_of_birth' => 'date',
        'passport_expired_date' => 'date',
        'employment_pass_expired_date' => 'date',
        'hire_date_mtsb' => 'date',
        'hire_date_msb' => 'date',
        'confirmation_of_appointment' => 'date',
        'end_duty' => 'date',
        'kwsp_employee_contribution' => 'decimal:2',
        'cgpa' => 'decimal:2',
        'spouse_working' => 'boolean',
        'declaration_correct' => 'boolean',
    ];

    public function children()
    {
        return $this->hasMany(StaffChild::class)->orderBy('child_no');
    }

    public function salaries()
    {
        return $this->hasMany(StaffSalary::class)->orderBy('year');
    }
}
