<?php

namespace Tests\Feature;

use App\Models\Alumni;
use App\Models\Batch;
use App\Models\Election;
use App\Models\ElectionCandidate;
use App\Models\ElectionPosition;
use App\Models\JobApplication;
use App\Models\JobListing;
use App\Models\MentorshipSetting;
use App\Models\Role;
use App\Models\Student;
use App\Models\User;
use App\Notifications\InternshipApplicationStatusUpdated;
use App\Notifications\InternshipApplicationSubmitted;
use Database\Seeders\MentorshipCategorySeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StudentInternshipAndPortalTest extends TestCase
{
    use RefreshDatabase;

    protected Batch $studentBatch;
    protected User $verifiedStudentUser;
    protected Student $verifiedStudent;
    protected User $adminUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->seed(MentorshipCategorySeeder::class);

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

        // Create verified student
        $this->verifiedStudentUser = User::factory()->create([
            'email' => 'student.verified@student.bup.edu.bd',
            'status' => User::STATUS_ACTIVE,
        ]);
        $studentRole = Role::where('slug', 'student')->firstOrFail();
        $this->verifiedStudentUser->roles()->attach($studentRole);

        $this->verifiedStudent = Student::create([
            'user_id' => $this->verifiedStudentUser->id,
            'batch_id' => $this->studentBatch->id,
            'student_id' => '23010101',
            'full_name' => 'Verified Student Name',
            'email' => $this->verifiedStudentUser->email,
            'phone' => '+8801711111111',
            'department' => 'Department of Information and Communication Technology',
            'session' => '2023-2024',
            'enrollment_year' => 2023,
            'expected_graduation_year' => 2026,
            'verification_status' => Student::VERIFICATION_STATUS_VERIFIED,
            'verified_at' => now(),
        ]);

        // Create admin user
        $this->adminUser = User::factory()->create([
            'email' => 'admin@bup.edu.bd',
            'status' => User::STATUS_ACTIVE,
        ]);
        $adminRole = Role::where('slug', 'admin')->firstOrFail();
        $this->adminUser->roles()->attach($adminRole);
    }

    protected function createPendingStudent(): array
    {
        $user = User::factory()->create([
            'email' => 'student.pending@student.bup.edu.bd',
            'status' => User::STATUS_ACTIVE,
        ]);
        $studentRole = Role::where('slug', 'student')->firstOrFail();
        $user->roles()->attach($studentRole);

        $student = Student::create([
            'user_id' => $user->id,
            'batch_id' => $this->studentBatch->id,
            'student_id' => '23010102',
            'full_name' => 'Pending Student Name',
            'email' => $user->email,
            'phone' => '+8801722222222',
            'department' => 'Department of Information and Communication Technology',
            'session' => '2023-2024',
            'enrollment_year' => 2023,
            'expected_graduation_year' => 2026,
            'verification_status' => Student::VERIFICATION_STATUS_PENDING,
            'verified_at' => null,
        ]);

        return [$user, $student];
    }

    public function test_student_sidebar_contains_exactly_three_items(): void
    {
        $response = $this->actingAs($this->verifiedStudentUser)->get(route('dashboard.mentorship.index'));
        $response->assertOk();

        // Exactly 3 menu items in student sidebar
        $response->assertSee('Find a Mentor');
        $response->assertSee('Internship Jobs');
        $response->assertSee('My Profile');

        // Strictly suppress alumni and administrative items
        $response->assertDontSee('Become a Mentor');
        $response->assertDontSee('Mentor Dashboard');
        $response->assertDontSee('My Digital ID');
        $response->assertDontSee('Alumni Import');
        $response->assertDontSee('Admin Panel');
        $response->assertDontSee('Batch Representative Panel');
        $response->assertDontSee('Job Board');
    }

    public function test_student_can_access_all_public_website_sections(): void
    {
        $publicUrls = [
            '/',
            '/about',
            '/contact',
            '/alumni',
            '/alumni-network',
            '/batches',
            '/announcements',
            '/events',
            '/gallery',
            '/achievements',
            '/committees',
        ];

        foreach ($publicUrls as $url) {
            $response = $this->actingAs($this->verifiedStudentUser)->get($url);
            $response->assertOk();
            $this->assertAuthenticatedAs($this->verifiedStudentUser);
        }
    }

    public function test_student_visiting_general_jobs_board_is_redirected_to_internships(): void
    {
        $response = $this->actingAs($this->verifiedStudentUser)->get(route('dashboard.jobs.index'));
        $response->assertRedirect(route('dashboard.internships.index'));
    }

    public function test_student_cannot_post_or_edit_jobs(): void
    {
        // GET create
        $response = $this->actingAs($this->verifiedStudentUser)->get(route('dashboard.jobs.create'));
        $response->assertForbidden();

        // POST store
        $postResponse = $this->actingAs($this->verifiedStudentUser)->post(route('dashboard.jobs.store'), [
            'title' => 'Software Engineer',
            'company' => 'Tech Corp',
            'description' => 'Great role.',
            'employment_type' => 'Full Time',
        ]);
        $postResponse->assertForbidden();

        $this->assertDatabaseMissing('job_listings', ['company' => 'Tech Corp']);
    }

    public function test_student_internships_board_displays_only_internships_and_excludes_full_time(): void
    {
        $fullTimeJob = JobListing::factory()->create([
            'title' => 'Senior Backend Engineer',
            'company' => 'Enterprise Corp',
            'employment_type' => 'Full Time',
            'status' => JobListing::STATUS_PUBLISHED,
        ]);

        $internshipJob = JobListing::factory()->create([
            'title' => 'Backend Engineering Intern',
            'company' => 'Startup Inc',
            'employment_type' => 'Internship',
            'status' => JobListing::STATUS_PUBLISHED,
            'work_mode' => 'remote',
            'is_paid' => true,
        ]);

        $response = $this->actingAs($this->verifiedStudentUser)->get(route('dashboard.internships.index'));
        $response->assertOk();

        // Must see the internship
        $response->assertSee('Backend Engineering Intern');
        $response->assertSee('Startup Inc');

        // Must NOT see the full-time job
        $response->assertDontSee('Senior Backend Engineer');
        $response->assertDontSee('Enterprise Corp');
    }

    public function test_student_can_filter_internships_by_work_mode_category_and_paid_status(): void
    {
        $remoteJob = JobListing::factory()->create([
            'title' => 'Remote Python Intern',
            'company' => 'Remote Co',
            'employment_type' => 'Internship',
            'status' => JobListing::STATUS_PUBLISHED,
            'work_mode' => 'remote',
            'category' => 'Backend Developer Intern',
            'is_paid' => true,
        ]);

        $onsiteJob = JobListing::factory()->create([
            'title' => 'Onsite Design Intern',
            'company' => 'Studio Co',
            'employment_type' => 'Internship',
            'status' => JobListing::STATUS_PUBLISHED,
            'work_mode' => 'on-site',
            'category' => 'UI/UX Design Intern',
            'is_paid' => false,
        ]);

        // Filter by work mode: remote
        $resRemote = $this->actingAs($this->verifiedStudentUser)->get(route('dashboard.internships.index', ['work_mode' => 'remote']));
        $resRemote->assertOk();
        $resRemote->assertSee('Remote Python Intern');
        $resRemote->assertDontSee('Onsite Design Intern');

        // Filter by category
        $resCategory = $this->actingAs($this->verifiedStudentUser)->get(route('dashboard.internships.index', ['category' => 'UI/UX Design Intern']));
        $resCategory->assertOk();
        $resCategory->assertSee('Onsite Design Intern');
        $resCategory->assertDontSee('Remote Python Intern');

        // Filter by compensation: paid
        $resPaid = $this->actingAs($this->verifiedStudentUser)->get(route('dashboard.internships.index', ['is_paid' => '1']));
        $resPaid->assertOk();
        $resPaid->assertSee('Remote Python Intern');
        $resPaid->assertDontSee('Onsite Design Intern');
    }

    public function test_verified_student_can_apply_for_internship_with_resume_upload(): void
    {
        Notification::fake();
        Storage::fake('public');

        $internship = JobListing::factory()->create([
            'title' => 'Mobile App Intern',
            'company' => 'AppDevs Ltd',
            'employment_type' => 'Internship',
            'status' => JobListing::STATUS_PUBLISHED,
        ]);

        $fakeResume = UploadedFile::fake()->create('student_cv.pdf', 500, 'application/pdf');

        $response = $this->actingAs($this->verifiedStudentUser)->post(route('dashboard.internships.apply', $internship), [
            'full_name' => 'Verified Student Name',
            'email' => $this->verifiedStudentUser->email,
            'phone' => '+8801711111111',
            'resume' => $fakeResume,
            'cover_letter' => 'I have built Flutter projects during my 3rd year.',
            'portfolio_url' => 'https://github.com/student',
            'linkedin_url' => 'https://linkedin.com/in/student',
        ]);

        $this->assertDatabaseHas('job_applications', [
            'job_listing_id' => $internship->id,
            'user_id' => $this->verifiedStudentUser->id,
            'student_id' => $this->verifiedStudent->id,
            'status' => JobApplication::STATUS_SUBMITTED,
        ]);

        $application = JobApplication::where('job_listing_id', $internship->id)->firstOrFail();
        $response->assertRedirect(route('dashboard.internships.applications.show', $application->id));
        $response->assertSessionHas('success');

        Storage::disk('public')->assertExists($application->resume_path);

        Notification::assertSentTo($this->verifiedStudentUser, InternshipApplicationSubmitted::class);
    }

    public function test_unverified_student_cannot_apply_for_internship(): void
    {
        [$pendingUser, $pendingStudent] = $this->createPendingStudent();

        $internship = JobListing::factory()->create([
            'title' => 'AI Intern',
            'company' => 'AI Labs',
            'employment_type' => 'Internship',
            'status' => JobListing::STATUS_PUBLISHED,
        ]);

        $fakeResume = UploadedFile::fake()->create('cv.pdf', 300, 'application/pdf');

        $response = $this->actingAs($pendingUser)->post(route('dashboard.internships.apply', $internship), [
            'full_name' => 'Pending Student',
            'email' => $pendingUser->email,
            'phone' => '+8801722222222',
            'resume' => $fakeResume,
        ]);

        $response->assertSessionHas('error');
        $this->assertDatabaseMissing('job_applications', [
            'job_listing_id' => $internship->id,
            'user_id' => $pendingUser->id,
        ]);
    }

    public function test_student_cannot_submit_duplicate_application_for_same_internship(): void
    {
        Storage::fake('public');

        $internship = JobListing::factory()->create([
            'title' => 'DevOps Intern',
            'company' => 'Cloud Ops',
            'employment_type' => 'Internship',
            'status' => JobListing::STATUS_PUBLISHED,
        ]);

        JobApplication::create([
            'job_listing_id' => $internship->id,
            'user_id' => $this->verifiedStudentUser->id,
            'student_id' => $this->verifiedStudent->id,
            'full_name' => $this->verifiedStudent->full_name,
            'email' => $this->verifiedStudentUser->email,
            'phone' => '+8801711111111',
            'resume_path' => 'internship_resumes/fake.pdf',
            'status' => JobApplication::STATUS_SUBMITTED,
        ]);

        // Attempt duplicate application
        $fakeResume = UploadedFile::fake()->create('new_cv.pdf', 400, 'application/pdf');

        $response = $this->actingAs($this->verifiedStudentUser)->post(route('dashboard.internships.apply', $internship), [
            'full_name' => $this->verifiedStudent->full_name,
            'email' => $this->verifiedStudentUser->email,
            'phone' => '+8801711111111',
            'resume' => $fakeResume,
        ]);

        $response->assertSessionHas('error', 'You have already submitted an application for this internship.');
        $this->assertEquals(1, JobApplication::where('job_listing_id', $internship->id)->count());
    }

    public function test_student_cannot_apply_for_non_internship_positions(): void
    {
        $fullTime = JobListing::factory()->create([
            'title' => 'Full Stack Engineer',
            'company' => 'FullTime Corp',
            'employment_type' => 'Full Time',
            'status' => JobListing::STATUS_PUBLISHED,
        ]);

        $fakeResume = UploadedFile::fake()->create('cv.pdf', 300, 'application/pdf');

        $response = $this->actingAs($this->verifiedStudentUser)->post(route('dashboard.internships.apply', $fullTime), [
            'full_name' => 'Verified Student',
            'email' => $this->verifiedStudentUser->email,
            'phone' => '+8801711111111',
            'resume' => $fakeResume,
        ]);

        $response->assertNotFound();
    }

    public function test_student_can_view_only_their_own_applications_and_can_withdraw(): void
    {
        $internship = JobListing::factory()->create([
            'title' => 'Cybersecurity Intern',
            'company' => 'SecureCorp',
            'employment_type' => 'Internship',
            'status' => JobListing::STATUS_PUBLISHED,
        ]);

        // Student A application
        $appA = JobApplication::create([
            'job_listing_id' => $internship->id,
            'user_id' => $this->verifiedStudentUser->id,
            'student_id' => $this->verifiedStudent->id,
            'full_name' => 'Student A',
            'email' => $this->verifiedStudentUser->email,
            'phone' => '+8801711111111',
            'resume_path' => 'internship_resumes/cvA.pdf',
            'status' => JobApplication::STATUS_SUBMITTED,
        ]);

        // Another student application
        $otherUser = User::factory()->create();
        $studentRole = Role::where('slug', 'student')->firstOrFail();
        $otherUser->roles()->attach($studentRole);
        $otherStudent = Student::create([
            'user_id' => $otherUser->id,
            'batch_id' => $this->studentBatch->id,
            'student_id' => '23010199',
            'full_name' => 'Student Other',
            'email' => $otherUser->email,
            'phone' => '+8801799999999',
            'department' => 'ICT',
            'verification_status' => Student::VERIFICATION_STATUS_VERIFIED,
        ]);
        $appOther = JobApplication::create([
            'job_listing_id' => $internship->id,
            'user_id' => $otherUser->id,
            'student_id' => $otherStudent->id,
            'full_name' => 'Student Other',
            'email' => $otherUser->email,
            'phone' => '+8801799999999',
            'resume_path' => 'internship_resumes/cvOther.pdf',
            'status' => JobApplication::STATUS_SUBMITTED,
        ]);

        // Verified Student A visits my-applications
        $resIndex = $this->actingAs($this->verifiedStudentUser)->get(route('dashboard.internships.my-applications'));
        $resIndex->assertOk();
        $resIndex->assertSee('Cybersecurity Intern');
        $resIndex->assertDontSee('Student Other');

        // Verified Student A visits other's application -> 403
        $resOther = $this->actingAs($this->verifiedStudentUser)->get(route('dashboard.internships.applications.show', $appOther->id));
        $resOther->assertForbidden();

        // Verified Student A visits own application -> 200
        $resOwn = $this->actingAs($this->verifiedStudentUser)->get(route('dashboard.internships.applications.show', $appA->id));
        $resOwn->assertOk();

        // Verified Student A withdraws application
        $resWithdraw = $this->actingAs($this->verifiedStudentUser)->patch(route('dashboard.internships.applications.withdraw', $appA->id));
        $resWithdraw->assertRedirect(route('dashboard.internships.my-applications'));

        $this->assertEquals(JobApplication::STATUS_WITHDRAWN, $appA->fresh()->status);
    }

    public function test_admin_can_review_application_and_update_status_triggering_notification(): void
    {
        Notification::fake();

        $internship = JobListing::factory()->create([
            'title' => 'Data Analyst Intern',
            'company' => 'Analytics Hub',
            'employment_type' => 'Internship',
            'status' => JobListing::STATUS_PUBLISHED,
        ]);

        $application = JobApplication::create([
            'job_listing_id' => $internship->id,
            'user_id' => $this->verifiedStudentUser->id,
            'student_id' => $this->verifiedStudent->id,
            'full_name' => $this->verifiedStudent->full_name,
            'email' => $this->verifiedStudentUser->email,
            'phone' => '+8801711111111',
            'resume_path' => 'internship_resumes/test_cv.pdf',
            'status' => JobApplication::STATUS_SUBMITTED,
        ]);

        // Admin views applications list
        $resList = $this->actingAs($this->adminUser)->get(route('admin.jobs.applications', $internship));
        $resList->assertOk();
        $resList->assertSee($this->verifiedStudent->full_name);

        // Admin updates status to shortlisted
        $resUpdate = $this->actingAs($this->adminUser)->patch(route('admin.jobs.applications.status', $application->id), [
            'status' => JobApplication::STATUS_SHORTLISTED,
            'notes' => 'Strong academic project portfolio.',
        ]);

        $resUpdate->assertRedirect();
        $this->assertEquals(JobApplication::STATUS_SHORTLISTED, $application->fresh()->status);
        $this->assertEquals('Strong academic project portfolio.', $application->fresh()->notes);

        Notification::assertSentTo($this->verifiedStudentUser, InternshipApplicationStatusUpdated::class);
    }

    public function test_student_cannot_access_alumni_digital_id_become_mentor_or_cast_election_vote(): void
    {
        // 1. Digital Alumni ID
        $resDigitalId = $this->actingAs($this->verifiedStudentUser)->get(route('dashboard.digital-id'));
        $resDigitalId->assertForbidden();

        // 2. Become a Mentor
        $resBecomeMentor = $this->actingAs($this->verifiedStudentUser)->get(route('dashboard.mentorship.become-mentor'));
        $resBecomeMentor->assertForbidden();

        // 3. Mentor Hub / Dashboard
        $resMentorHub = $this->actingAs($this->verifiedStudentUser)->get(route('dashboard.mentorship.mentor'));
        $resMentorHub->assertForbidden();

        // 4. Election voting
        $election = Election::factory()->create([
            'type' => Election::TYPE_ONLINE,
            'status' => Election::STATUS_ONGOING,
            'start_time' => now()->subDay(),
            'end_time' => now()->addDay(),
        ]);
        $position = ElectionPosition::factory()->create(['election_id' => $election->id]);
        $candidate = ElectionCandidate::factory()->create(['election_position_id' => $position->id]);

        $voteResponse = $this->actingAs($this->verifiedStudentUser)->post(route('dashboard.elections.vote', $election), [
            'position_id' => $position->id,
            'candidate_id' => $candidate->id,
        ]);

        // Vote should be rejected because user is not an alumnus
        $voteResponse->assertSessionHas('error');
        $this->assertDatabaseMissing('election_votes', [
            'election_id' => $election->id,
            'voter_id' => $this->verifiedStudentUser->id,
        ]);
    }
}

