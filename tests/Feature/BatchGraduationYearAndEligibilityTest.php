<?php

namespace Tests\Feature;

use App\Models\Alumni;
use App\Models\Batch;
use App\Models\MentorshipEligibilityOverride;
use App\Models\MentorshipSetting;
use App\Models\Role;
use App\Models\Student;
use App\Models\User;
use App\Services\MentorshipEligibilityService;
use Database\Seeders\BatchSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BatchGraduationYearAndEligibilityTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);

        $this->adminUser = User::factory()->create();
        $adminRole = Role::where('slug', 'admin')->firstOrFail();
        $this->adminUser->roles()->attach($adminRole);

        // Seed verified batches B01-B08
        $this->seed(BatchSeeder::class);

        MentorshipSetting::current()->update([
            'cohort_mode' => MentorshipSetting::MODE_MANUAL,
            'latest_graduation_year' => 2025,
            'mentorship_enabled' => true,
        ]);
    }

    /**
     * 1. Test verified batch mapping for B01 through B08.
     */
    public function test_all_eight_official_batches_have_verified_mappings(): void
    {
        $expected = [
            'B01' => ['admission' => 2015, 'graduation' => 2018, 'duration' => 4, 'standard' => true],
            'B02' => ['admission' => 2016, 'graduation' => 2019, 'duration' => 4, 'standard' => true],
            'B03' => ['admission' => 2017, 'graduation' => 2020, 'duration' => 4, 'standard' => true],
            'B04' => ['admission' => 2018, 'graduation' => 2021, 'duration' => 4, 'standard' => true],
            'B05' => ['admission' => 2019, 'graduation' => 2022, 'duration' => 4, 'standard' => true],
            'B06' => ['admission' => 2020, 'graduation' => 2023, 'duration' => 4, 'standard' => true],
            'B07' => ['admission' => 2021, 'graduation' => 2024, 'duration' => 4, 'standard' => true],
            'B08' => ['admission' => 2022, 'graduation' => 2025, 'duration' => 4, 'standard' => true],
        ];

        foreach ($expected as $code => $data) {
            $batch = Batch::where('batch_code', $code)->first();
            $this->assertNotNull($batch, "Batch {$code} must exist in the database.");
            $this->assertEquals($data['admission'], $batch->admission_year, "Batch {$code} admission year must be {$data['admission']}.");
            $this->assertEquals($data['graduation'], $batch->graduation_year, "Batch {$code} graduation year must be {$data['graduation']}.");
            $this->assertEquals($data['duration'], $batch->academic_duration, "Batch {$code} academic duration must be {$data['duration']} years.");
            $this->assertEquals($data['standard'], $batch->isStandardDuration(), "Batch {$code} standard duration check failed.");
            $this->assertNull($batch->duration_exception_reason, "Batch {$code} should have no exception reason.");
        }
    }

    /**
     * 2. Test batch creation requires admission_year and graduation_year.
     */
    public function test_admission_and_graduation_year_are_required_when_creating_batch(): void
    {
        $this->actingAs($this->adminUser)
            ->post('/admin/batches', [
                'batch_name' => 'Batch Test Missing',
                'batch_code' => 'BTEST-01',
                'status' => 'active',
            ])
            ->assertSessionHasErrors(['admission_year', 'graduation_year']);
    }

    /**
     * 3. Test standard 4-year duration validation (rejection without reason).
     */
    public function test_exceptional_duration_is_rejected_without_administrative_reason(): void
    {
        $this->actingAs($this->adminUser)
            ->post('/admin/batches', [
                'batch_name' => 'Batch 09',
                'batch_code' => 'B09',
                'admission_year' => 2023,
                'graduation_year' => 2028, // 6 years instead of 4 (2026)
                'duration_exception_reason' => null,
                'status' => 'active',
            ])
            ->assertSessionHasErrors(['graduation_year', 'duration_exception_reason']);
    }

    /**
     * 4. Test exceptional duration is accepted when administrative reason is provided.
     */
    public function test_exceptional_duration_is_accepted_with_administrative_reason(): void
    {
        $this->actingAs($this->adminUser)
            ->post('/admin/batches', [
                'batch_name' => 'Batch 09',
                'batch_code' => 'B09',
                'admission_year' => 2023,
                'graduation_year' => 2028,
                'duration_exception_reason' => 'Approved 5-year dual degree extended program',
                'status' => 'active',
            ])
            ->assertRedirect('/admin/batches');

        $this->assertDatabaseHas('batches', [
            'batch_code' => 'B09',
            'admission_year' => 2023,
            'graduation_year' => 2028,
            'duration_exception_reason' => 'Approved 5-year dual degree extended program',
        ]);
    }

    /**
     * 5. Test mentorship eligibility for B01-B07 (eligible to apply as mentors).
     */
    public function test_b01_to_b07_alumni_are_eligible_to_apply_as_mentors(): void
    {
        $service = app(MentorshipEligibilityService::class);
        $alumniRole = Role::where('slug', 'alumni')->firstOrFail();

        $batches = ['B01', 'B02', 'B03', 'B04', 'B05', 'B06', 'B07'];

        foreach ($batches as $code) {
            $batch = Batch::where('batch_code', $code)->firstOrFail();

            $user = User::factory()->create();
            $user->roles()->attach($alumniRole);

            // Alumnus has NO personal graduation_year (like imported master data), inherits batch year
            $alumni = Alumni::factory()->active()->create([
                'user_id' => $user->id,
                'batch_id' => $batch->id,
                'graduation_year' => null,
                'verification_status' => Alumni::VERIFICATION_STATUS_VERIFIED,
            ]);

            $eligibility = $service->getUserEligibility($user);

            $this->assertFalse($eligibility['can_find_mentor'], "Alumnus from {$code} should not find mentor.");
            $this->assertTrue($eligibility['can_apply_as_mentor'], "Alumnus from {$code} should be eligible to apply as mentor.");
            $this->assertEquals('senior_alumni', $eligibility['role_type'], "Alumnus from {$code} must be senior_alumni.");
            $this->assertEquals($batch->graduation_year, $eligibility['graduation_year'], "Alumnus from {$code} should inherit batch graduation year.");
        }
    }

    /**
     * 6. Test mentorship eligibility for B08 (newest graduating cohort, eligible as mentee).
     */
    public function test_b08_alumni_are_identified_as_latest_cohort_and_eligible_as_mentees(): void
    {
        $service = app(MentorshipEligibilityService::class);
        $alumniRole = Role::where('slug', 'alumni')->firstOrFail();

        $batchB08 = Batch::where('batch_code', 'B08')->firstOrFail();

        $user = User::factory()->create();
        $user->roles()->attach($alumniRole);

        $alumni = Alumni::factory()->active()->create([
            'user_id' => $user->id,
            'batch_id' => $batchB08->id,
            'graduation_year' => null,
            'verification_status' => Alumni::VERIFICATION_STATUS_VERIFIED,
        ]);

        $eligibility = $service->getUserEligibility($user);

        $this->assertTrue($eligibility['can_find_mentor'], 'B08 alumnus should be eligible to find mentor.');
        $this->assertFalse($eligibility['can_apply_as_mentor'], 'B08 alumnus should not be able to apply as mentor.');
        $this->assertEquals('newest_alumni', $eligibility['role_type'], 'B08 alumnus must be classified as newest_alumni.');
        $this->assertEquals(2025, $eligibility['graduation_year']);
    }

    /**
     * 7. Test current student eligibility (eligible to find mentor).
     */
    public function test_current_verified_students_are_eligible_to_find_mentors(): void
    {
        $service = app(MentorshipEligibilityService::class);
        $studentRole = Role::where('slug', 'student')->firstOrFail();

        $user = User::factory()->create();
        $user->roles()->attach($studentRole);

        $student = Student::create([
            'user_id' => $user->id,
            'student_id' => '22010999',
            'full_name' => 'Current Student',
            'email' => 'student.current@student.bup.edu.bd',
            'session' => '2022-2023',
            'enrollment_year' => 2022,
            'expected_graduation_year' => 2026,
            'verification_status' => Student::VERIFICATION_STATUS_VERIFIED,
            'verified_at' => now(),
            'status' => Student::STATUS_ACTIVE,
        ]);

        $eligibility = $service->getUserEligibility($user);

        $this->assertTrue($eligibility['can_find_mentor'], 'Current verified student must be eligible to find mentor.');
        $this->assertFalse($eligibility['can_apply_as_mentor'], 'Current student cannot apply as mentor.');
        $this->assertEquals('student', $eligibility['role_type']);
    }

    /**
     * 8. Test unknown graduation year handling (when both batch and alumni graduation year are null).
     */
    public function test_unknown_graduation_year_triggers_unmapped_with_clear_error(): void
    {
        $service = app(MentorshipEligibilityService::class);
        $alumniRole = Role::where('slug', 'alumni')->firstOrFail();

        $unmappedBatch = Batch::factory()->create([
            'admission_year' => null,
            'graduation_year' => null,
        ]);

        $user = User::factory()->create();
        $user->roles()->attach($alumniRole);

        Alumni::factory()->active()->create([
            'user_id' => $user->id,
            'batch_id' => $unmappedBatch->id,
            'graduation_year' => null,
            'verification_status' => Alumni::VERIFICATION_STATUS_VERIFIED,
        ]);

        $eligibility = $service->getUserEligibility($user);

        $this->assertFalse($eligibility['can_find_mentor']);
        $this->assertFalse($eligibility['can_apply_as_mentor']);
        $this->assertEquals('alumni_unmapped', $eligibility['role_type']);
        $this->assertStringContainsString('Graduation year could not be determined', $eligibility['reason']);
    }

    /**
     * 9. Test existing alumni data integrity: individual graduation_year is preserved,
     * and batch graduation year is used as primary cohort reference.
     */
    public function test_existing_alumni_individual_graduation_year_is_not_overwritten(): void
    {
        $service = app(MentorshipEligibilityService::class);
        $alumniRole = Role::where('slug', 'alumni')->firstOrFail();
        $batchB01 = Batch::where('batch_code', 'B01')->firstOrFail();

        $user = User::factory()->create();
        $user->roles()->attach($alumniRole);

        // Alumnus has existing personal graduation year recorded as 2020 in DB (mismatch with B01's 2018)
        $alumni = Alumni::factory()->active()->create([
            'user_id' => $user->id,
            'batch_id' => $batchB01->id,
            'graduation_year' => 2020,
            'verification_status' => Alumni::VERIFICATION_STATUS_VERIFIED,
        ]);

        // Verify individual database record is untouched
        $this->assertEquals(2020, $alumni->fresh()->graduation_year);

        // Eligibility uses the official batch graduation year (2018) as primary cohort reference
        $eligibility = $service->getUserEligibility($user);
        $this->assertEquals(2018, $eligibility['graduation_year']);
        $this->assertEquals('senior_alumni', $eligibility['role_type']);
        $this->assertTrue($eligibility['can_apply_as_mentor']);
    }

    /**
     * 10. Test admin override takes precedence over batch and cohort calculations.
     */
    public function test_admin_override_takes_precedence(): void
    {
        $service = app(MentorshipEligibilityService::class);
        $alumniRole = Role::where('slug', 'alumni')->firstOrFail();
        $batchB01 = Batch::where('batch_code', 'B01')->firstOrFail();

        $user = User::factory()->create();
        $user->roles()->attach($alumniRole);

        Alumni::factory()->active()->create([
            'user_id' => $user->id,
            'batch_id' => $batchB01->id,
            'verification_status' => Alumni::VERIFICATION_STATUS_VERIFIED,
        ]);

        // Without override -> senior_alumni (mentor)
        $initial = $service->getUserEligibility($user);
        $this->assertTrue($initial['can_apply_as_mentor']);

        // Admin adds explicit force-mentee override
        MentorshipEligibilityOverride::create([
            'user_id' => $user->id,
            'override_type' => MentorshipEligibilityOverride::OVERRIDE_FORCE_MENTEE,
            'reason' => 'Explicit career transition counseling exception approved by dean.',
            'created_by' => $this->adminUser->id,
        ]);

        $overridden = $service->getUserEligibility($user);
        $this->assertTrue($overridden['can_find_mentor']);
        $this->assertFalse($overridden['can_apply_as_mentor']);
        $this->assertEquals('mentee', $overridden['role_type']);
        $this->assertTrue($overridden['override_applied']);
    }

    /**
     * 11. Test Cohort Data Completeness Audit calculations and settings page view.
     */
    public function test_cohort_audit_data_calculations_and_admin_view(): void
    {
        $service = app(MentorshipEligibilityService::class);
        $audit = $service->getCohortAuditData();

        $this->assertArrayHasKey('batch_audits', $audit);
        $this->assertArrayHasKey('total_mismatches', $audit);
        $this->assertArrayHasKey('total_missing_alumni_years', $audit);

        // Visit settings page as Admin
        $response = $this->actingAs($this->adminUser)->get(route('admin.mentorship.settings'));
        $response->assertOk();
        $response->assertSee('Cohort Data Completeness Audit by Batch');
        $response->assertSee('Admission Year');
        $response->assertSee('Academic Duration');
        $response->assertSee('B01');
        $response->assertSee('B08');
        $response->assertSee('4 Years (Standard)');
    }
}
