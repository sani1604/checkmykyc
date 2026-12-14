<?php

namespace Tests\Feature;

use App\Enums\OnboardingStatus;
use App\Models\OnboardingApplication;
use App\Models\Organisation;
use App\Models\User;
use App\Models\Wallet;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\RefreshesDatabaseSafely;
use Tests\TestCase;

/**
 * Client KYC onboarding wizard — the core product journey:
 * business details → directors → documents → consent → review/submit,
 * plus status tracking and the admin review queue.
 */
class OnboardingTest extends TestCase
{
    use RefreshesDatabaseSafely;

    private User $user;

    private Organisation $org;

    protected function setUp(): void
    {
        parent::setUp();
        $this->refreshDatabaseSafely();

        (new RoleSeeder())->run();

        $this->org = Organisation::create([
            'name' => 'Onboard Org',
            'legal_name' => 'Onboard Org Pvt Ltd',
            'email' => 'onboard'.uniqid().'@x.com',
            'status' => 'active',
        ]);
        Wallet::create(['organisation_id' => $this->org->id, 'balance' => 500.0, 'currency' => 'INR']);

        $this->user = User::create([
            'organisation_id' => $this->org->id,
            'name' => 'Owner',
            'email' => 'owner'.uniqid().'@x.com',
            'role' => 'owner',
            'status' => 'active',
            'password' => bcrypt('Password@123'),
            'email_verified_at' => now(),
        ]);
        $this->user->syncRoles(['customer']);
        $this->actingAs($this->user);
    }

    private function step1Payload(array $overrides = []): array
    {
        return array_merge([
            'client_name' => 'Acme Industries Pvt Ltd',
            'client_type' => 'company',
            'client_pan' => 'AACCA1234A',
            'gstin' => '07AAAAA0000A1Z5',
            'incorporation_no' => 'U74999UP2020PTC123456',
            'industry' => 'Manufacturing',
            'email' => 'client@acme.example',
            'mobile' => '+919876543210',
            'address_line' => 'Sector 63, Noida',
            'city' => 'Noida',
            'state' => 'Uttar Pradesh',
            'pincode' => '201301',
        ], $overrides);
    }

    private function createDraft(array $overrides = []): OnboardingApplication
    {
        $this->post('/dashboard/onboarding', $this->step1Payload($overrides))->assertRedirect();

        return OnboardingApplication::latest('id')->firstOrFail();
    }

    private function walkWizard(OnboardingApplication $app): void
    {
        // Step 2 — directors
        $this->put('/dashboard/onboarding/'.$app->id, [
            'step' => 2,
            'directors' => [
                ['name' => 'Ravi Kumar', 'pan' => 'BDRPK4567L', 'dob' => '1985-04-12', 'designation' => 'Director', 'shareholding_percent' => '70'],
                ['name' => 'Sunita Devi', 'pan' => 'CUXPD8765M', 'dob' => '1988-09-30', 'designation' => 'Director', 'shareholding_percent' => '30'],
            ],
        ])->assertRedirect();

        // Step 3 — documents (fake uploads)
        Storage::fake('local');
        $this->put('/dashboard/onboarding/'.$app->id, [
            'step' => 3,
            'documents' => [
                'pan_card' => UploadedFile::fake()->create('pan.pdf', 120, 'application/pdf'),
                'incorporation_certificate' => UploadedFile::fake()->create('incorp.pdf', 200, 'application/pdf'),
                'address_proof' => UploadedFile::fake()->create('address.jpg', 90, 'image/jpeg'),
                'bank_statement' => UploadedFile::fake()->create('bank.pdf', 150, 'application/pdf'),
                'photo' => UploadedFile::fake()->create('photo.png', 40, 'image/png'),
            ],
        ])->assertRedirect();

        // Step 4 — consent
        $this->put('/dashboard/onboarding/'.$app->id, [
            'step' => 4,
            'consent_verify' => '1',
            'consent_declaration' => '1',
            'consent_authority' => '1',
            'consent_name' => 'Ravi Kumar',
        ])->assertRedirect();
    }

    public function test_index_and_create_pages_render(): void
    {
        $this->get('/dashboard/onboarding')->assertOk()->assertSee('Client KYC Onboarding');
        $this->get('/dashboard/onboarding/create')->assertOk()->assertSee('Business details');
    }

    public function test_full_wizard_journey_to_submitted(): void
    {
        $app = $this->createDraft();
        $this->assertSame('draft', $app->status->value);
        $this->assertSame(2, $app->current_step);
        $this->assertDatabaseHas('onboarding_events', ['onboarding_application_id' => $app->id, 'event' => 'created']);

        $this->get('/dashboard/onboarding/'.$app->id.'/edit?step=2')->assertOk()->assertSee('Directors & partners');
        $this->walkWizard($app);

        $app->refresh();
        $this->assertSame(5, $app->current_step);
        $this->assertCount(2, $app->directors);
        $this->assertCount(5, $app->documents);
        $this->assertNotNull($app->consent_at);

        $this->get('/dashboard/onboarding/'.$app->id.'/edit?step=5')->assertOk()->assertSee('Review & submit');

        $this->post('/dashboard/onboarding/'.$app->id.'/submit')->assertRedirect(route('dashboard.onboarding.show', $app));
        $app->refresh();
        $this->assertSame('submitted', $app->status->value);
        $this->assertNotNull($app->submitted_at);

        $this->get('/dashboard/onboarding/'.$app->id)->assertOk()
            ->assertSee('Submitted')
            ->assertSee('Acme Industries Pvt Ltd')
            ->assertSee('Activity timeline');
    }

    public function test_step1_validation_rejects_bad_pan(): void
    {
        $this->post('/dashboard/onboarding', $this->step1Payload(['client_pan' => 'not-a-pan']))
            ->assertSessionHasErrors('client_pan');
        $this->assertSame(0, OnboardingApplication::count());
    }

    public function test_director_shareholding_cannot_exceed_100(): void
    {
        $app = $this->createDraft();
        $this->put('/dashboard/onboarding/'.$app->id, [
            'step' => 2,
            'directors' => [
                ['name' => 'A', 'pan' => 'BDRPK4567L', 'dob' => '1985-04-12', 'designation' => 'Director', 'shareholding_percent' => '60'],
                ['name' => 'B', 'pan' => 'CUXPD8765M', 'dob' => '1988-09-30', 'designation' => 'Director', 'shareholding_percent' => '50'],
            ],
        ])->assertSessionHasErrors();
        $this->assertSame(0, $app->fresh()->directors()->count());
    }

    public function test_submit_requires_documents_and_steps(): void
    {
        $app = $this->createDraft();
        $this->post('/dashboard/onboarding/'.$app->id.'/submit')
            ->assertSessionHasErrors('submit');
        $this->assertSame('draft', $app->fresh()->status->value);
    }

    public function test_document_download_is_scoped_to_own_org(): void
    {
        $app = $this->createDraft();
        $this->walkWizard($app);

        $doc = $app->documents()->where('doc_type', 'pan_card')->firstOrFail();
        $this->get('/dashboard/onboarding/'.$app->id.'/documents/'.$doc->id)->assertOk();

        // Another org cannot see this application at all.
        $otherOrg = Organisation::create(['name' => 'Other', 'legal_name' => 'Other', 'status' => 'active']);
        $other = User::create([
            'organisation_id' => $otherOrg->id,
            'name' => 'Other', 'email' => 'other'.uniqid().'@x.com',
            'role' => 'owner', 'status' => 'active',
            'password' => bcrypt('Password@123'), 'email_verified_at' => now(),
        ]);
        $other->syncRoles(['customer']);

        $this->actingAs($other)
            ->get('/dashboard/onboarding/'.$app->id)
            ->assertNotFound();
        $this->actingAs($other)
            ->get('/dashboard/onboarding/'.$app->id.'/documents/'.$doc->id)
            ->assertNotFound();
        $this->actingAs($this->user);
    }

    public function test_draft_can_be_discarded_but_submitted_cannot(): void
    {
        $app = $this->createDraft();
        $this->delete('/dashboard/onboarding/'.$app->id)
            ->assertRedirect(route('dashboard.onboarding.index'));
        $this->assertNull($app->fresh());

        $app2 = $this->createDraft();
        $this->walkWizard($app2);
        $this->post('/dashboard/onboarding/'.$app2->id.'/submit');
        $this->delete('/dashboard/onboarding/'.$app2->id)
            ->assertSessionHasErrors('discard');
        $this->assertNotNull($app2->fresh());
    }

    public function test_admin_review_lifecycle(): void
    {
        $admin = User::create([
            'organisation_id' => null,
            'name' => 'Ops', 'email' => 'ops'.uniqid().'@x.com',
            'role' => 'operations_manager', 'status' => 'active',
            'password' => bcrypt('Password@123'), 'email_verified_at' => now(),
        ]);
        $admin->syncRoles(['operations_manager']);

        $app = $this->createDraft();
        $this->walkWizard($app);
        $this->post('/dashboard/onboarding/'.$app->id.'/submit');

        $this->actingAs($admin);
        $this->get('/admin/onboarding')->assertOk()->assertSee('Acme Industries');
        $this->get('/admin/onboarding/'.$app->id)->assertOk()->assertSee('Review actions');

        // start review
        $this->post('/admin/onboarding/'.$app->id.'/status', ['action' => 'start_review'])
            ->assertRedirect();
        $this->assertSame('in_review', $app->fresh()->status->value);

        // query requires notes
        $this->post('/admin/onboarding/'.$app->id.'/status', ['action' => 'query'])
            ->assertSessionHasErrors();
        $this->post('/admin/onboarding/'.$app->id.'/status', ['action' => 'query', 'notes' => 'Please clarify the address proof.'])
            ->assertRedirect();
        $app->refresh();
        $this->assertSame('query', $app->status->value);
        $this->assertSame('Please clarify the address proof.', $app->review_notes);

        // client responds & resubmits
        $this->actingAs($this->user);
        $this->post('/dashboard/onboarding/'.$app->id.'/resubmit', ['response' => 'New electricity bill attached'])
            ->assertRedirect();
        $this->assertSame('submitted', $app->fresh()->status->value);

        // back to admin → review again → verify
        $this->actingAs($admin);
        $this->post('/admin/onboarding/'.$app->id.'/status', ['action' => 'start_review']);
        $this->post('/admin/onboarding/'.$app->id.'/status', ['action' => 'verify'])
            ->assertRedirect();
        $app->refresh();
        $this->assertSame('verified', $app->status->value);
        $this->assertNotNull($app->reviewed_at);

        $this->assertDatabaseHas('audit_logs', ['action' => 'onboarding.verify']);
        $this->get('/admin/onboarding/'.$app->id)->assertOk()->assertSee('KYC verified');

        // client sees verified state
        $this->actingAs($this->user);
        $this->get('/dashboard/onboarding/'.$app->id)->assertOk()->assertSee('KYC verified');
    }

    public function test_rejected_action_needs_notes_and_valid_from_state(): void
    {
        $admin = User::create([
            'organisation_id' => null,
            'name' => 'Ops2', 'email' => 'ops2'.uniqid().'@x.com',
            'role' => 'operations_manager', 'status' => 'active',
            'password' => bcrypt('Password@123'), 'email_verified_at' => now(),
        ]);
        $admin->syncRoles(['operations_manager']);

        $app = $this->createDraft();
        $this->walkWizard($app);
        $this->post('/dashboard/onboarding/'.$app->id.'/submit');

        $this->actingAs($admin);
        // Cannot verify a merely-submitted application (must start review first).
        $this->post('/admin/onboarding/'.$app->id.'/status', ['action' => 'verify'])
            ->assertSessionHasErrors('action');
        $this->post('/admin/onboarding/'.$app->id.'/status', ['action' => 'reject', 'notes' => 'PAN does not match records.'])
            ->assertRedirect();
        $this->assertSame('rejected', $app->fresh()->status->value);
    }

    public function test_customer_cannot_access_admin_review_queue(): void
    {
        $this->get('/admin/onboarding')->assertForbidden();
    }

    public function test_onboarding_appears_in_sidebar_and_overview_cta(): void
    {
        $this->get('/dashboard')->assertOk()->assertSee('Client Onboarding')->assertSee('Start onboarding');
    }
}
