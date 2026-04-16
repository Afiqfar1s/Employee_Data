<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class StaffSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        $rows = [
            ['no' => 1, 'staff_no' => 'MBK001', 'name' => 'Nur Aini Binte Mohd Karim', 'division' => 'Finance', 'department' => 'Accounting', 'position' => 'Senior Accountant', 'phone_mobile' => '0123456789', 'email_work' => 'mbk001@microcorp.com.my', 'marital_status' => 'Single'],
            ['no' => 2, 'staff_no' => 'MBK002', 'name' => 'Ahmad Razak Bin Abdullah', 'division' => 'Operations', 'department' => 'Production', 'position' => 'Operations Manager', 'phone_mobile' => '0198765432', 'email_work' => 'mbk002@microcorp.com.my', 'marital_status' => 'Married'],
            ['no' => 3, 'staff_no' => 'MBK003', 'name' => 'Siti Mariam Binti Hassan', 'division' => 'Human Resource', 'department' => 'Recruitment', 'position' => 'HR Executive', 'phone_mobile' => '0105432167', 'email_work' => 'mbk003@microcorp.com.my', 'marital_status' => 'Married'],
            ['no' => 4, 'staff_no' => 'MBK004', 'name' => 'Mohd Faizal Bin Ismail', 'division' => 'IT', 'department' => 'Infrastructure', 'position' => 'IT Manager', 'phone_mobile' => '0176789234', 'email_work' => 'mbk004@microcorp.com.my', 'marital_status' => 'Married'],
            ['no' => 5, 'staff_no' => 'MBK005', 'name' => 'Lim Mei Ling', 'division' => 'Marketing', 'department' => 'Brand', 'position' => 'Marketing Specialist', 'phone_mobile' => '0162345678', 'email_work' => 'mbk005@microcorp.com.my', 'marital_status' => 'Single'],
            ['no' => 6, 'staff_no' => 'MBK006', 'name' => 'Ravi Shankar A/L Rajathan', 'division' => 'Sales', 'department' => 'Business Development', 'position' => 'BD Manager', 'phone_mobile' => '0129876543', 'email_work' => 'mbk006@microcorp.com.my', 'marital_status' => 'Married'],
            ['no' => 7, 'staff_no' => 'MBK007', 'name' => 'Ivy Tan Pui Yee', 'division' => 'Compliance', 'department' => 'Legal', 'position' => 'Compliance Officer', 'phone_mobile' => '0184567890', 'email_work' => 'mbk007@microcorp.com.my', 'marital_status' => 'Single'],
            ['no' => 8, 'staff_no' => 'MBK008', 'name' => 'Khairul Azman Bin Sulaiman', 'division' => 'Operations', 'department' => 'Maintenance', 'position' => 'Supervisor', 'phone_mobile' => '0193456789', 'email_work' => 'mbk008@microcorp.com.my', 'marital_status' => 'Married'],
            ['no' => 9, 'staff_no' => 'MBK009', 'name' => 'Norhayati Binti Mahmud', 'division' => 'Finance', 'department' => 'Payroll', 'position' => 'Payroll Admin', 'phone_mobile' => '0112345678', 'email_work' => 'mbk009@microcorp.com.my', 'marital_status' => 'Married'],
            ['no' => 10, 'staff_no' => 'MBK010', 'name' => 'Vikram Kumar Singhan', 'division' => 'IT', 'department' => 'Development', 'position' => 'Senior Developer', 'phone_mobile' => '0167890123', 'email_work' => 'mbk010@microcorp.com.my', 'marital_status' => 'Single'],
        ];

        foreach ($rows as &$row) {
            $row['created_at'] = $now;
            $row['updated_at'] = $now;
        }

        DB::table('staff')->upsert($rows, ['staff_no'], ['no', 'name', 'division', 'department', 'position', 'phone_mobile', 'email_work', 'marital_status', 'updated_at']);

        $staffMap = DB::table('staff')->pluck('id', 'staff_no');

        DB::table('staff_children')->delete();
        DB::table('staff_salaries')->delete();

        $childRows = [
            ['staff_no' => 'MBK002', 'child_no' => 1, 'full_name' => 'Aisyah Razak', 'date_of_birth' => '2016-05-21', 'sex' => 'Female', 'working_education_status' => 'Education', 'marital_status' => 'Single'],
            ['staff_no' => 'MBK003', 'child_no' => 1, 'full_name' => 'Imran Hassan', 'date_of_birth' => '2014-10-10', 'sex' => 'Male', 'working_education_status' => 'Education', 'marital_status' => 'Single'],
            ['staff_no' => 'MBK009', 'child_no' => 1, 'full_name' => 'Hana Mahmud', 'date_of_birth' => '2012-03-17', 'sex' => 'Female', 'working_education_status' => 'Education', 'marital_status' => 'Single'],
        ];

        foreach ($childRows as $child) {
            if (!isset($staffMap[$child['staff_no']])) {
                continue;
            }

            DB::table('staff_children')->insert([
                'staff_id' => $staffMap[$child['staff_no']],
                'child_no' => $child['child_no'],
                'full_name' => $child['full_name'],
                'date_of_birth' => $child['date_of_birth'],
                'sex' => $child['sex'],
                'working_education_status' => $child['working_education_status'],
                'marital_status' => $child['marital_status'],
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        foreach ($staffMap as $staffNo => $staffId) {
            for ($year = 2024; $year <= 2026; $year++) {
                DB::table('staff_salaries')->insert([
                    'staff_id' => $staffId,
                    'year' => $year,
                    'amount' => 3500 + (($staffId * 150) + (($year - 2024) * 120)),
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }
}
