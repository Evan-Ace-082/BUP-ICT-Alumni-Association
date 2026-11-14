<?php

namespace Tests\Feature;

use App\Models\Alumni;
use App\Models\Batch;
use App\Models\MentorProfile;
use App\Models\MentorshipCategory;
use App\Models\MentorshipRequest;
use App\Models\MentorshipSetting;
use App\Models\Role;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\MentorshipCategorySeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MentorshipFilterTest extends TestCase
{
    use RefreshDatabase;

    protected User $studentUser;
    protected Student $student;
    protected Batch $batch2018;
    protected Batch $batch2020;
    protected MentorshipCategory $catSoftware;
    protected MentorshipCategory $catCareer;
    protected MentorshipCategory $catCyber;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->seed(MentorshipCategorySeeder::class);

        MentorshipSetting::current()->update([
            'cohort_mode' => MentorshipSetting::MODE_MANUAL,
            'latest_graduation_year' => 2025,
            'mentorship_enabled' => true,
        ]);

        $this->catSoftware = MentorshipCategory::orderBy('id')->firstOrFail();
        $this->catCareer = MentorshipCategory::orderBy('id')->skip(1)->firstOrFail();
        $this->catCyber = MentorshipCategory::orderBy('id')->skip(2)->firstOrFail();

        $this->batch2018 = Batch::factory()->create([
            'batch_code' => 'B01',
            'admission_year' => 2015,
            'graduation_year' => 2018,
        ]);

        $this->batch2020 = Batch::factory()->create([
            'batch_code' => 'B03',
            'admission_year' => 2017,
            'graduation_year' => 2020,
        ]);

        $studentBatch = Batch::factory()->create([
            'batch_code' => 'B09',
            'admission_year' => 2023,
            'graduation_year' => 2026,
        ]);

        // Create verified student user
        $this->studentUser = User::factory()->create([
            'email' => 'student.filter@student.bup.edu.bd',
            'status' => User::STATUS_ACTIVE,
        ]);
        $studentRole = Role::where('slug', 'student')->firstOrFail();
        $this->studentUser->roles()->attach($studentRole);

        $this->student = Student::create([
            'user_id' => $this->studentUser->id,
            'batch_id' => $studentBatch->id,
            'student_id' => '23010999',
            'full_name' => 'Mentee Student',
            'email' => $this->studentUser->email,
            'phone' => '+8801700000000',
            'department' => 'ICT',
            'session' => '2023-2024',
            'enrollment_year' => 2023,
            'expected_graduation_year' => 2026,
            'verification_status' => Student::VERIFICATION_STATUS_VERIFIED,
            'verified_at' => now(),
        ]);
    }

    protected function createMentor(
        string $fullName,
        Batch $batch,
        string $company,
        string $designation,
        string $mode,
        array $categoryIds
    ): MentorProfile {
        $user = User::factory()->create(['name' => $fullName]);
        $alumniRole = Role::where('slug', 'alumni')->firstOrFail();
        $user->roles()->attach($alumniRole);

        $alumni = Alumni::factory()->active()->create([
            'user_id' => $user->id,
            'full_name' => $fullName,
            'batch_id' => $batch->id,
            'graduation_year' => $batch->graduation_year,
            'company' => $company,
            'designation' => $designation,
        ]);

        $profile = MentorProfile::create([
            'user_id' => $user->id,
            'alumni_id' => $alumni->id,
            'status' => MentorProfile::STATUS_APPROVED,
            'current_designation' => $designation,
            'company' => $company,
            'industry' => 'Technology',
            'country' => 'Bangladesh',
            'city' => 'Dhaka',
            'preferred_mentee_audience' => 'both',
            'preferred_language' => 'English',
            'mentorship_mode' => $mode,
            'years_of_experience' => 5,
            'bio' => "Bio for {$fullName}",
            'max_mentees' => 3,
            'is_paused' => false,
            'approved_at' => now(),
        ]);

        $profile->categories()->sync($categoryIds);

        return $profile;
    }

    public function test_clicking_one_category_does_not_produce_http_500(): void
    {
        $this->createMentor(
            'Rahim Software',
            $this->batch2018,
            'Google',
            'Senior Engineer',
            'online',
            [$this->catSoftware->id]
        );

        $response = $this->actingAs($this->studentUser)->get(route('dashboard.mentorship.index', [
            'categories' => [$this->catSoftware->id],
        ]));

        $response->assertOk();
        $response->assertSee('Rahim Software');
        $response->assertSee('Showing 1 mentors');
    }

    public function test_selecting_multiple_categories_works(): void
    {
        $mentor1 = $this->createMentor(
            'Rahim Software',
            $this->batch2018,
            'Google',
            'Senior Engineer',
            'online',
            [$this->catSoftware->id]
        );

        $mentor2 = $this->createMentor(
            'Karim Career',
            $this->batch2020,
            'Amazon',
            'Engineering Manager',
            'offline',
            [$this->catCareer->id]
        );

        $mentor3 = $this->createMentor(
            'Sadia Cyber',
            $this->batch2018,
            'CrowdStrike',
            'Security Analyst',
            'both',
            [$this->catCyber->id]
        );

        // Filter for Software and Career
        $response = $this->actingAs($this->studentUser)->get(route('dashboard.mentorship.index', [
            'categories' => [$this->catSoftware->id, $this->catCareer->id],
        ]));

        $response->assertOk();
        $response->assertSee('Rahim Software');
        $response->assertSee('Karim Career');
        $response->assertDontSee('Sadia Cyber');
        $response->assertSee('Showing 2 mentors');
    }

    public function test_search_and_category_filters_work_together(): void
    {
        $this->createMentor(
            'Tanvir Rahman',
            $this->batch2018,
            'Meta',
            'Staff Software Engineer',
            'online',
            [$this->catSoftware->id]
        );

        $this->createMentor(
            'Tanvir Hasan',
            $this->batch2020,
            'Netflix',
            'DevOps Specialist',
            'online',
            [$this->catCyber->id]
        );

        // Search for "Tanvir" AND category Software
        $response = $this->actingAs($this->studentUser)->get(route('dashboard.mentorship.index', [
            'search' => 'Tanvir',
            'categories' => [$this->catSoftware->id],
        ]));

        $response->assertOk();
        $response->assertSee('Tanvir Rahman');
        $response->assertDontSee('Tanvir Hasan');
        $response->assertSee('Showing 1 mentors');
    }

    public function test_batch_and_graduation_year_filters_work(): void
    {
        $this->createMentor(
            'Senior 2018 Alum',
            $this->batch2018,
            'Datasoft',
            'Lead Dev',
            'online',
            [$this->catSoftware->id]
        );

        $this->createMentor(
            'Mid 2020 Alum',
            $this->batch2020,
            'Therap',
            'Software Engineer',
            'online',
            [$this->catSoftware->id]
        );

        // Filter by batch_id
        $resBatch = $this->actingAs($this->studentUser)->get(route('dashboard.mentorship.index', [
            'batch_id' => $this->batch2018->id,
        ]));
        $resBatch->assertOk();
        $resBatch->assertSee('Senior 2018 Alum');
        $resBatch->assertDontSee('Mid 2020 Alum');
        $resBatch->assertSee('Showing 1 mentors');

        // Filter by graduation_year
        $resYear = $this->actingAs($this->studentUser)->get(route('dashboard.mentorship.index', [
            'graduation_year' => 2020,
        ]));
        $resYear->assertOk();
        $resYear->assertSee('Mid 2020 Alum');
        $resYear->assertDontSee('Senior 2018 Alum');
        $resYear->assertSee('Showing 1 mentors');
    }

    public function test_company_and_mode_filters_work(): void
    {
        $this->createMentor(
            'Alice Online',
            $this->batch2018,
            'Microsoft',
            'Architect',
            'online',
            [$this->catSoftware->id]
        );

        $this->createMentor(
            'Bob Offline',
            $this->batch2020,
            'Microsoft',
            'Developer',
            'offline',
            [$this->catSoftware->id]
        );

        $this->createMentor(
            'Charlie Online',
            $this->batch2018,
            'Google',
            'Researcher',
            'online',
            [$this->catSoftware->id]
        );

        // Filter company: Microsoft
        $resCompany = $this->actingAs($this->studentUser)->get(route('dashboard.mentorship.index', [
            'company' => 'Microsoft',
        ]));
        $resCompany->assertOk();
        $resCompany->assertSee('Alice Online');
        $resCompany->assertSee('Bob Offline');
        $resCompany->assertDontSee('Charlie Online');
        $resCompany->assertSee('Showing 2 mentors');

        // Filter company: Microsoft AND mode: offline
        $resMode = $this->actingAs($this->studentUser)->get(route('dashboard.mentorship.index', [
            'company' => 'Microsoft',
            'mode' => 'offline',
        ]));
        $resMode->assertOk();
        $resMode->assertSee('Bob Offline');
        $resMode->assertDontSee('Alice Online');
        $resMode->assertSee('Showing 1 mentors');
    }

    public function test_empty_results_display_showing_0_mentors_without_errors(): void
    {
        // No mentors match this filter
        $response = $this->actingAs($this->studentUser)->get(route('dashboard.mentorship.index', [
            'search' => 'NonExistentMentorName12345',
            'categories' => [$this->catSoftware->id],
        ]));

        $response->assertOk();
        $response->assertSee('Showing 0 mentors');
        $response->assertSee('No Mentors Found');
        $response->assertSee('Clear All Filters');
    }

    public function test_reset_filters_works(): void
    {
        $this->createMentor(
            'Alum A',
            $this->batch2018,
            'Company A',
            'Dev',
            'online',
            [$this->catSoftware->id]
        );

        // Apply a filter that matches nothing
        $filteredResponse = $this->actingAs($this->studentUser)->get(route('dashboard.mentorship.index', [
            'search' => 'ZeroMatch',
        ]));
        $filteredResponse->assertOk();
        $filteredResponse->assertSee('Showing 0 mentors');

        // Visiting clean URL (as Reset Filters does) returns all mentors
        $resetResponse = $this->actingAs($this->studentUser)->get(route('dashboard.mentorship.index'));
        $resetResponse->assertOk();
        $resetResponse->assertSee('Alum A');
        $resetResponse->assertSee('Showing 1 mentors');
    }

    public function test_mentor_profile_and_request_functionality_remain_intact(): void
    {
        $mentor = $this->createMentor(
            'Mentor Target',
            $this->batch2018,
            'Acme Tech',
            'Principal Engineer',
            'online',
            [$this->catSoftware->id]
        );

        // Student visits show page
        $resShow = $this->actingAs($this->studentUser)->get(route('dashboard.mentorship.show', $mentor));
        $resShow->assertOk();
        $resShow->assertSee('Mentor Target');
        $resShow->assertSee('Principal Engineer');
        $resShow->assertSee('Acme Tech');

        // Student submits request
        $resRequest = $this->actingAs($this->studentUser)->post(route('dashboard.mentorship.request.mentor', $mentor), [
            'category_id' => $this->catSoftware->id,
            'mentorship_topic' => 'Career guidance on system design',
            'goals' => 'Improve high-level system architecture skills',
            'message' => 'Hello, I would love your mentorship.',
            'preferred_meeting_mode' => 'online',
        ]);

        $resRequest->assertRedirect(route('dashboard.mentorship.show', $mentor));
        $this->assertDatabaseHas('mentorship_requests', [
            'mentor_id' => $mentor->user_id,
            'mentee_id' => $this->studentUser->id,
            'category_id' => $this->catSoftware->id,
            'status' => MentorshipRequest::STATUS_PENDING,
        ]);
    }
}
