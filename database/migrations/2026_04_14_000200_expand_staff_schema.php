<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('staff', function (Blueprint $table) {
            $columns = [
                'nric' => fn () => $table->string('nric', 30)->nullable()->after('name'),
                'date_of_birth' => fn () => $table->date('date_of_birth')->nullable(),
                'place_of_birth' => fn () => $table->string('place_of_birth')->nullable(),
                'permanent_address' => fn () => $table->text('permanent_address')->nullable(),
                'current_address' => fn () => $table->text('current_address')->nullable(),
                'mailing_address' => fn () => $table->text('mailing_address')->nullable(),
                'phone_mobile' => fn () => $table->string('phone_mobile', 30)->nullable(),
                'phone_home' => fn () => $table->string('phone_home', 30)->nullable(),
                'email_work' => fn () => $table->string('email_work')->nullable(),
                'email_personal' => fn () => $table->string('email_personal')->nullable(),
                'sex' => fn () => $table->string('sex', 20)->nullable(),
                'race' => fn () => $table->string('race', 60)->nullable(),
                'nationality' => fn () => $table->string('nationality', 60)->nullable(),
                'religion' => fn () => $table->string('religion', 60)->nullable(),

                'emergency_name' => fn () => $table->string('emergency_name')->nullable(),
                'emergency_relationship' => fn () => $table->string('emergency_relationship', 60)->nullable(),
                'emergency_phone_mobile' => fn () => $table->string('emergency_phone_mobile', 30)->nullable(),
                'emergency_phone_home' => fn () => $table->string('emergency_phone_home', 30)->nullable(),
                'emergency_address' => fn () => $table->text('emergency_address')->nullable(),

                'bank_name' => fn () => $table->string('bank_name')->nullable(),
                'bank_branch' => fn () => $table->string('bank_branch')->nullable(),
                'account_no' => fn () => $table->string('account_no', 60)->nullable(),

                'kwsp_no' => fn () => $table->string('kwsp_no', 60)->nullable(),
                'kwsp_employee_contribution' => fn () => $table->decimal('kwsp_employee_contribution', 10, 2)->nullable(),
                'income_tax_no' => fn () => $table->string('income_tax_no', 60)->nullable(),
                'socso_no' => fn () => $table->string('socso_no', 60)->nullable(),

                'passport_no' => fn () => $table->string('passport_no', 60)->nullable(),
                'passport_expired_date' => fn () => $table->date('passport_expired_date')->nullable(),
                'employment_pass_no' => fn () => $table->string('employment_pass_no', 60)->nullable(),
                'employment_pass_expired_date' => fn () => $table->date('employment_pass_expired_date')->nullable(),

                'division' => fn () => $table->string('division')->nullable(),
                'department' => fn () => $table->string('department')->nullable(),
                'position' => fn () => $table->string('position')->nullable(),
                'job_status' => fn () => $table->string('job_status', 60)->nullable(),
                'hire_date_mtsb' => fn () => $table->date('hire_date_mtsb')->nullable(),
                'hire_date_msb' => fn () => $table->date('hire_date_msb')->nullable(),
                'confirmation_of_appointment' => fn () => $table->date('confirmation_of_appointment')->nullable(),
                'end_duty' => fn () => $table->date('end_duty')->nullable(),

                'marital_status' => fn () => $table->string('marital_status', 40)->nullable(),
                'spouse_name' => fn () => $table->string('spouse_name')->nullable(),
                'spouse_nationality' => fn () => $table->string('spouse_nationality', 60)->nullable(),
                'spouse_working' => fn () => $table->boolean('spouse_working')->default(false),
                'spouse_ic_no' => fn () => $table->string('spouse_ic_no', 60)->nullable(),
                'spouse_income_tax_no' => fn () => $table->string('spouse_income_tax_no', 60)->nullable(),

                'total_children' => fn () => $table->unsignedInteger('total_children')->default(0),
                'total_children_below_18' => fn () => $table->unsignedInteger('total_children_below_18')->default(0),
                'total_children_above_18' => fn () => $table->unsignedInteger('total_children_above_18')->default(0),

                'father_name' => fn () => $table->string('father_name')->nullable(),
                'mother_name' => fn () => $table->string('mother_name')->nullable(),

                'qualification_level' => fn () => $table->string('qualification_level')->nullable(),
                'course_name' => fn () => $table->string('course_name')->nullable(),
                'institution_name' => fn () => $table->string('institution_name')->nullable(),
                'graduation_year' => fn () => $table->unsignedSmallInteger('graduation_year')->nullable(),
                'cgpa' => fn () => $table->decimal('cgpa', 4, 2)->nullable(),
                'declaration_correct' => fn () => $table->boolean('declaration_correct')->default(false),
            ];

            foreach ($columns as $name => $createColumn) {
                if (!Schema::hasColumn('staff', $name)) {
                    $createColumn();
                }
            }
        });

        if (!Schema::hasTable('staff_children')) {
            Schema::create('staff_children', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('staff_id')->index();
                $table->unsignedTinyInteger('child_no');
                $table->string('full_name')->nullable();
                $table->date('date_of_birth')->nullable();
                $table->string('sex', 20)->nullable();
                $table->string('working_education_status')->nullable();
                $table->string('marital_status', 40)->nullable();
                $table->timestamps();
                $table->unique(['staff_id', 'child_no']);
            });
        }

        if (!Schema::hasTable('staff_salaries')) {
            Schema::create('staff_salaries', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('staff_id')->index();
                $table->unsignedSmallInteger('year');
                $table->decimal('amount', 12, 2)->nullable();
                $table->timestamps();
                $table->unique(['staff_id', 'year']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('staff_salaries');
        Schema::dropIfExists('staff_children');
    }
};
