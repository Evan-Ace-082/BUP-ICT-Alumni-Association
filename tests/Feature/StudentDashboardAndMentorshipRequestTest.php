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
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StudentDashboardAndMentorshipRequestTest extends TestCase
{
    use RefreshDatabase;

    protected Batch $seniorBatch;
    protected Batch $latestBatch;
    protected Batch $studentBatch;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->seed(MentorshipCategorySeeder::class);

        // Batches
        $this->seniorBatch = Batch::factory()->create([
            'batch_code' => 'B05',
            'admission_year' => 2019,
            'graduation_year' => 2022,
        ]);

        $this->latestBatch = Batch::factory()->create([
            'batch_code' => 'B08',
            'admission_year' => 2022,
            'graduation_year' => 2025,
        ]);

        $this->studentBatch = Batch::factory()->create([
            'batch_code' => 'B09',
            'admission_year' => 2023,
            'graduation_year' => 2026,
        ]);

        MentorshipSetting::current()->update([
            'cohort_mode' => MentorshipSetting::MODE_MANUAL,
            'latest_graduation_year' => 2025,
            'mentorship_enabled' => true,
        ]);
    }

    protected function createStudentUser(string $verificationStatus = Student::VERIFICATION_STATUS_VERIFIED): array
    {
        $user = User::factory()->create(['email' => 'student' . rand(100, 999) . '@student.bup.edu.bd']);
        $studentRole = Role::where('slug', 'student')->firstOrFail();
        $user->roles()->attach($studentRole);

        $student = Student::create([
            'user_id' => $user->id,
            'batch_id' => $this->studentBatch->id,
            'student_id' => '23010' . rand(100, 999),
            'full_name' => 'Current Student Test',
            'email' => $user->email,
            'phone' => '+8801700000000',
            'department' => 'Department of Information and Communication Technology',
            'session' => '2023-2024',
            'enrollment_year' => 2023,
            'expected_graduation_year' => 2026,
            'verification_status' => $verificationStatus,
            'verified_at' => $verificationStatus === Student::VERIFICATION_STATUS_VERIFIED ? now() : null,
            'status' => Student::STATUS_ACTIVE,
        ]);

        return [$user, $student];
    }

    protected function createSeniorAlumniUser(bool $isMentor = false): array
    {
        $user = User::factory()->create(['email' => 'senior' . rand(100, 999) . '@example.com']);
        $alumniRole = Role::where('slug', 'alumni')->firstOrFail();
        $user->roles()->attach($alumniRole);

        $alumni = Alumni::factory()->active()->create([
            'user_id' => $user->id,
            'batch_id' => $this->seniorBatch->id,
            'full_name' => 'Senior Alumni Mentor',
            'graduation_year' => 2022,
            'verification_status' => Alumni::VERIFICATION_STATUS_VERIFIED,
            'mentorship' => $isMentor,
        ]);

        $profile = null;
        if ($isMentor) {
            $profile = MentorProfile::create([
                'user_id' => $user->id,
                'alumni_id' => $alumni->id,
                'status' => MentorProfile::STATUS_APPROVED,
                'current_designation' => 'Principal Software Engineer',
                'company' => 'Tech Corp',
                'sector' => 'Technology',
                'country' => 'Bangladesh',
                'city' => 'Dhaka',
                'years_of_experience' => 6,
                'bio' => 'Experienced engineer guiding students.',
                'preferred_mentee_audience' => 'both',
                'mentorship_mode' => 'both',
                'preferred_language' => 'English',
                'max_mentees' => 5,
                'approved_at' => now(),
            ]);
            $category = MentorshipCategory::first();
            if ($category) {
                $profile->categories()->attach($category->id);
            }
        }

        return [$user, $alumni, $profile];
    }

    protected function createLatestCohortAlumniUser(): array
    {
        $user = User::factory()->create(['email' => 'latest' . rand(100, 999) . '@example.com']);
        $alumniRole = Role::where('slug', 'alumni')->firstOrFail();
        $user->roles()->attach($alumniRole);

        $alumni = Alumni::factory()->active()->create([
            'user_id' => $user->id,
            'batch_id' => $this->latestBatch->id,
            'full_name' => 'Recent Graduate Alumnus',
            'graduation_year' => 2025,
            'verification_status' => Alumni::VERIFICATION_STATUS_VERIFIED,
            'mentorship' => false,
        ]);

        return [$user, $alumni];
    }

    public function test_student_dashboard_index_redirects_to_mentorship(): void
    {
        [$studentUser] = $this->createStudentUser();

        $response = $this->actingAs($studentUser)->get('/dashboard');

        $response->assertRedirect(route('dashboard.mentorship.index'));
    }

    public function test_student_sidebar_contains_only_two_main_items(): void
    {
        [$studentUser] = $this->createStudentUser();

        $response = $this->actingAs($studentUser)->get(route('dashboard.mentorship.index'));

        $response->assertOk();
        $response->assertSee('Find a Mentor');
        $response->assertSee('Internship Jobs');
        $response->assertSee('My Profile');

        // Verify alumni-only features are suppressed for students
        $response->assertDontSee('My Digital ID');
        $response->assertDontSee('My Batch');
        $response->assertDontSee('Job Board');
        $response->assertDontSee('My Achievements');
        $response->assertDontSee('Elections &amp; Voting', false);
    }

    public function test_student_cannot_access_digital_id_or_batch_pages(): void
    {
        [$studentUser] = $this->createStudentUser();

        $this->actingAs($studentUser)
            ->get('/dashboard/digital-id')
            ->assertForbidden();

        $this->actingAs($studentUser)
            ->get('/dashboard/batch')
            ->assertForbidden();
    }

    public function test_student_profile_displays_academic_and_account_fields_only(): void
    {
        [$studentUser, $student] = $this->createStudentUser();

        $response = $this->actingAs($studentUser)->get('/dashboard/profile');

        $response->assertOk();
        $response->assertSee($student->student_id);
        $response->assertSee($student->full_name);
        $response->assertSee('Department of Information and Communication Technology');
        $response->assertSee('Academic Information');
        $response->assertSee('Verified Student Account');

        // Verify alumni fields are absent
        $response->assertDontSee('Current job / institution');
        $response->assertDontSee('Higher studies');
        $response->assertDontSee('Blood group');
    }

    public function test_student_can_update_profile_phone_and_photo(): void
    {
        Storage::fake('public');
        [$studentUser, $student] = $this->createStudentUser();

        $photo = UploadedFile::fake()->image('avatar.jpg');

        $response = $this->actingAs($studentUser)->put('/dashboard/profile', [
            'phone' => '+8801711223344',
            'photo' => $photo,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('status', 'Student profile updated successfully.');

        $student->refresh();
        $this->assertEquals('+8801711223344', $student->phone);
        $this->assertEquals('+8801711223344', $studentUser->fresh()->phone);
        $this->assertNotNull($student->profile_photo);
        Storage::disk('public')->assertExists($student->profile_photo);
    }

    public function test_verified_student_can_send_mentorship_request(): void
    {
        [$studentUser] = $this->createStudentUser();
        [$mentorUser, , $mentorProfile] = $this->createSeniorAlumniUser(isMentor: true);

        $category = MentorshipCategory::first();

        $response = $this->actingAs($studentUser)->post("/dashboard/mentorship/{$mentorProfile->id}/request", [
            'category_id' => $category?->id,
            'specific_topic' => 'Career advice in software engineering',
            'reason' => 'Looking for senior guidance',
            'career_goals' => 'Join top tech company',
            'preferred_mode' => 'online',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('status', 'Mentorship request sent successfully.');

        $this->assertDatabaseHas('mentorship_requests', [
            'mentor_id' => $mentorUser->id,
            'mentee_id' => $studentUser->id,
            'status' => MentorshipRequest::STATUS_PENDING,
        ]);
    }

    public function test_pending_student_sees_pending_banner_and_cannot_see_request_button(): void
    {
        [$pendingStudentUser] = $this->createStudentUser(verificationStatus: Student::VERIFICATION_STATUS_PENDING);
        [, , $mentorProfile] = $this->createSeniorAlumniUser(isMentor: true);

        $response = $this->actingAs($pendingStudentUser)->get('/dashboard/mentorship');

        $response->assertOk();
        $response->assertSee('Verification Pending');
        $response->assertDontSee('You are viewing mentors as an alumnus');
        $response->assertDontSee("data-bs-target=\"#requestModal{$mentorProfile->id}\"", false);
    }

    public function test_pending_student_submitting_request_redirects_with_friendly_error(): void
    {
        [$pendingStudentUser] = $this->createStudentUser(verificationStatus: Student::VERIFICATION_STATUS_PENDING);
        [, , $mentorProfile] = $this->createSeniorAlumniUser(isMentor: true);

        $category = MentorshipCategory::first();

        // Web request: friendly redirect with error message
        $response = $this->actingAs($pendingStudentUser)->post("/dashboard/mentorship/{$mentorProfile->id}/request", [
            'category_id' => $category?->id,
            'specific_topic' => 'Guidance needed',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('error');
        $this->assertStringContainsString('pending verification', session('error'));

        // JSON/AJAX request: returns structured JSON with 422
        $jsonResponse = $this->actingAs($pendingStudentUser)->postJson("/dashboard/mentorship/{$mentorProfile->id}/request", [
            'category_id' => $category?->id,
            'specific_topic' => 'Guidance needed',
        ]);

        $jsonResponse->assertStatus(422);
        $jsonResponse->assertJsonStructure(['message', 'error']);
    }

    public function test_senior_alumni_cannot_send_mentorship_request_and_receives_friendly_error(): void
    {
        [$seniorUser] = $this->createSeniorAlumniUser(isMentor: false);
        [, , $mentorProfile] = $this->createSeniorAlumniUser(isMentor: true);

        $category = MentorshipCategory::first();

        // Web request
        $response = $this->actingAs($seniorUser)->post("/dashboard/mentorship/{$mentorProfile->id}/request", [
            'category_id' => $category?->id,
            'specific_topic' => 'Guidance needed',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('error');
        $this->assertStringContainsString('newest cohort graduates', session('error'));

        // JSON request
        $jsonResponse = $this->actingAs($seniorUser)->postJson("/dashboard/mentorship/{$mentorProfile->id}/request", [
            'category_id' => $category?->id,
            'specific_topic' => 'Guidance needed',
        ]);

        $jsonResponse->assertStatus(422);
    }

    public function test_latest_cohort_alumni_can_send_mentorship_request(): void
    {
        [$latestAlumniUser] = $this->createLatestCohortAlumniUser();
        [$mentorUser, , $mentorProfile] = $this->createSeniorAlumniUser(isMentor: true);

        $category = MentorshipCategory::first();

        $response = $this->actingAs($latestAlumniUser)->post("/dashboard/mentorship/{$mentorProfile->id}/request", [
            'category_id' => $category?->id,
            'specific_topic' => 'First job transition guidance',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('status', 'Mentorship request sent successfully.');

        $this->assertDatabaseHas('mentorship_requests', [
            'mentor_id' => $mentorUser->id,
            'mentee_id' => $latestAlumniUser->id,
            'status' => MentorshipRequest::STATUS_PENDING,
        ]);
    }
}

