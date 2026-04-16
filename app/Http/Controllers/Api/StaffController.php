<?php

namespace App\Http\Controllers\Api;

use App\Models\Staff;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class StaffController extends Controller
{
    private array $fillable = [
        'no', 'staff_no', 'name', 'nric', 'date_of_birth', 'place_of_birth',
        'permanent_address', 'current_address', 'mailing_address',
        'phone_mobile', 'phone_home', 'email_work', 'email_personal',
        'sex', 'race', 'nationality', 'religion',
        'emergency_name', 'emergency_relationship', 'emergency_phone_mobile', 'emergency_phone_home', 'emergency_address',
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

    public function index(Request $request)
    {
        $query = trim((string) $request->query('q', ''));
        $perPage = max(1, min(100, (int) $request->query('per_page', 10)));
        $page = max(1, (int) $request->query('page', 1));

        $staffQuery = Staff::query()
            ->select(['id', 'no', 'staff_no', 'name', 'division', 'department', 'position'])
            ->orderBy('no');

        if ($query !== '') {
            $staffQuery->where(function ($q) use ($query) {
                $q->where('no', 'like', "%{$query}%")
                    ->orWhere('staff_no', 'like', "%{$query}%")
                    ->orWhere('name', 'like', "%{$query}%");
            });
        }

        $found = (clone $staffQuery)->count();
        $paginator = $staffQuery->paginate($perPage, ['*'], 'page', $page);
        $total = Staff::count();

        return response()->json([
            'total' => $total,
            'found' => $found,
            'data' => $paginator->items(),
            'current_page' => $paginator->currentPage(),
            'last_page' => $paginator->lastPage(),
            'per_page' => $paginator->perPage(),
        ]);
    }

    public function show(Staff $staff)
    {
        $staff->load(['children', 'salaries']);
        return response()->json($staff);
    }

    public function store(Request $request)
    {
        $payload = $this->validatePayload($request);

        $staff = DB::transaction(function () use ($payload) {
            $staff = Staff::create(collect($payload)->only($this->fillable)->toArray());
            $this->syncChildrenAndSalaries($staff, $payload);
            return $staff->load(['children', 'salaries']);
        });

        return response()->json($staff, 201);
    }

    public function update(Request $request, Staff $staff)
    {
        $payload = $this->validatePayload($request, $staff->id);

        $updated = DB::transaction(function () use ($staff, $payload) {
            $staff->fill(collect($payload)->only($this->fillable)->toArray());
            $staff->save();
            $this->syncChildrenAndSalaries($staff, $payload);
            return $staff->load(['children', 'salaries']);
        });

        return response()->json($updated);
    }

    public function destroy(Staff $staff)
    {
        $staff->delete();
        return response()->json(['message' => 'Staff deleted successfully.']);
    }

    private function validatePayload(Request $request, ?int $staffId = null): array
    {
        return $request->validate([
            'no' => ['required', 'integer', Rule::unique('staff', 'no')->ignore($staffId)],
            'staff_no' => ['required', 'string', 'max:20', Rule::unique('staff', 'staff_no')->ignore($staffId)],
            'name' => ['required', 'string', 'max:255'],

            'nric' => ['nullable', 'string', 'max:30'],
            'date_of_birth' => ['nullable', 'date'],
            'place_of_birth' => ['nullable', 'string', 'max:255'],
            'permanent_address' => ['nullable', 'string'],
            'current_address' => ['nullable', 'string'],
            'mailing_address' => ['nullable', 'string'],
            'phone_mobile' => ['nullable', 'string', 'max:30'],
            'phone_home' => ['nullable', 'string', 'max:30'],
            'email_work' => ['nullable', 'email', 'max:255'],
            'email_personal' => ['nullable', 'email', 'max:255'],
            'sex' => ['nullable', 'string', 'max:20'],
            'race' => ['nullable', 'string', 'max:60'],
            'nationality' => ['nullable', 'string', 'max:60'],
            'religion' => ['nullable', 'string', 'max:60'],

            'emergency_name' => ['nullable', 'string', 'max:255'],
            'emergency_relationship' => ['nullable', 'string', 'max:60'],
            'emergency_phone_mobile' => ['nullable', 'string', 'max:30'],
            'emergency_phone_home' => ['nullable', 'string', 'max:30'],
            'emergency_address' => ['nullable', 'string'],

            'bank_name' => ['nullable', 'string', 'max:255'],
            'bank_branch' => ['nullable', 'string', 'max:255'],
            'account_no' => ['nullable', 'string', 'max:60'],

            'kwsp_no' => ['nullable', 'string', 'max:60'],
            'kwsp_employee_contribution' => ['nullable', 'numeric'],
            'income_tax_no' => ['nullable', 'string', 'max:60'],
            'socso_no' => ['nullable', 'string', 'max:60'],

            'passport_no' => ['nullable', 'string', 'max:60'],
            'passport_expired_date' => ['nullable', 'date'],
            'employment_pass_no' => ['nullable', 'string', 'max:60'],
            'employment_pass_expired_date' => ['nullable', 'date'],

            'division' => ['nullable', 'string', 'max:255'],
            'department' => ['nullable', 'string', 'max:255'],
            'position' => ['nullable', 'string', 'max:255'],
            'job_status' => ['nullable', 'string', 'max:60'],
            'hire_date_mtsb' => ['nullable', 'date'],
            'hire_date_msb' => ['nullable', 'date'],
            'confirmation_of_appointment' => ['nullable', 'date'],
            'end_duty' => ['nullable', 'date'],

            'marital_status' => ['nullable', 'string', 'max:40'],
            'spouse_name' => ['nullable', 'string', 'max:255'],
            'spouse_nationality' => ['nullable', 'string', 'max:60'],
            'spouse_working' => ['nullable', 'boolean'],
            'spouse_ic_no' => ['nullable', 'string', 'max:60'],
            'spouse_income_tax_no' => ['nullable', 'string', 'max:60'],

            'total_children' => ['nullable', 'integer', 'min:0'],
            'total_children_below_18' => ['nullable', 'integer', 'min:0'],
            'total_children_above_18' => ['nullable', 'integer', 'min:0'],

            'father_name' => ['nullable', 'string', 'max:255'],
            'mother_name' => ['nullable', 'string', 'max:255'],

            'qualification_level' => ['nullable', 'string', 'max:255'],
            'course_name' => ['nullable', 'string', 'max:255'],
            'institution_name' => ['nullable', 'string', 'max:255'],
            'graduation_year' => ['nullable', 'integer', 'min:1900', 'max:2100'],
            'cgpa' => ['nullable', 'numeric', 'min:0', 'max:4'],
            'declaration_correct' => ['nullable', 'boolean'],

            'children' => ['nullable', 'array'],
            'children.*.child_no' => ['required_with:children', 'integer', 'min:1', 'max:20'],
            'children.*.full_name' => ['nullable', 'string', 'max:255'],
            'children.*.date_of_birth' => ['nullable', 'date'],
            'children.*.sex' => ['nullable', 'string', 'max:20'],
            'children.*.working_education_status' => ['nullable', 'string', 'max:255'],
            'children.*.marital_status' => ['nullable', 'string', 'max:40'],

            'salaries' => ['nullable', 'array'],
            'salaries.*.year' => ['required_with:salaries', 'integer', 'min:2015', 'max:2100'],
            'salaries.*.amount' => ['nullable', 'numeric', 'min:0'],
        ], [
            'no.required' => 'NO is required.',
            'no.unique' => 'NO has already been used.',
            'staff_no.required' => 'Staff number is required.',
            'staff_no.unique' => 'Staff number already exists.',
            'name.required' => 'Name as per IC is required.',
            'email_work.email' => 'Work email must be a valid email address.',
            'email_personal.email' => 'Personal email must be a valid email address.',
            'cgpa.max' => 'CGPA cannot be more than 4.00.',
            'children.*.child_no.required_with' => 'Each child row must have Child No.',
            'salaries.*.year.required_with' => 'Each salary row must have Year.',
        ], [
            'no' => 'NO',
            'staff_no' => 'STAFF NO',
            'name' => 'NAME AS PER IC',
            'nric' => 'NRIC',
            'date_of_birth' => 'Date of Birth',
            'phone_mobile' => 'Phone Mobile',
            'email_work' => 'Work Email',
            'email_personal' => 'Personal Email',
            'division' => 'Division',
            'department' => 'Department',
            'position' => 'Position',
            'marital_status' => 'Marital Status',
            'qualification_level' => 'Qualification Level',
            'graduation_year' => 'Graduation Year',
            'cgpa' => 'CGPA',
        ]);
    }

    private function syncChildrenAndSalaries(Staff $staff, array $payload): void
    {
        if (array_key_exists('children', $payload)) {
            $staff->children()->delete();
            $children = collect($payload['children'] ?? [])
                ->filter(fn ($child) => !empty($child['child_no']))
                ->map(fn ($child) => [
                    'child_no' => $child['child_no'],
                    'full_name' => $child['full_name'] ?? null,
                    'date_of_birth' => $child['date_of_birth'] ?? null,
                    'sex' => $child['sex'] ?? null,
                    'working_education_status' => $child['working_education_status'] ?? null,
                    'marital_status' => $child['marital_status'] ?? null,
                ])
                ->values()
                ->all();

            if (!empty($children)) {
                $staff->children()->createMany($children);
            }
        }

        if (array_key_exists('salaries', $payload)) {
            $staff->salaries()->delete();
            $salaries = collect($payload['salaries'] ?? [])
                ->filter(fn ($salary) => !empty($salary['year']))
                ->map(fn ($salary) => [
                    'year' => $salary['year'],
                    'amount' => $salary['amount'] ?? null,
                ])
                ->values()
                ->all();

            if (!empty($salaries)) {
                $staff->salaries()->createMany($salaries);
            }
        }
    }
}
