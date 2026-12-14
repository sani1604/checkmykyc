<?php

namespace Database\Seeders;

use App\Enums\OnboardingStatus;
use App\Models\OnboardingApplication;
use App\Models\Organisation;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * Demo client KYC onboarding so the review queue isn't empty.
 */
class OnboardingSeeder extends Seeder
{
    public function run(): void
    {
        $org = Organisation::where('email', 'developer@checkyourkyc.in')->first()
            ?: Organisation::first();
        if (! $org) {
            return;
        }

        $user = User::where('organisation_id', $org->id)->first();

        $app = OnboardingApplication::updateOrCreate(
            ['public_id' => 'onb_demo00000000000001'],
            [
                'organisation_id' => $org->id,
                'created_by' => $user?->id,
                'client_name' => 'Glowstone Traders Pvt Ltd',
                'client_type' => 'company',
                'client_pan' => 'AACCG1234F',
                'gstin' => '09AACCG1234F1Z8',
                'incorporation_no' => 'U52100UP2019PTC112233',
                'industry' => 'Wholesale trading',
                'email' => 'accounts@glowstone.example',
                'mobile' => '+919812345678',
                'address_line' => 'B-14, Sector 15, Noida',
                'city' => 'Noida',
                'state' => 'Uttar Pradesh',
                'pincode' => '201301',
                'status' => OnboardingStatus::InReview,
                'current_step' => 5,
                'consent_name' => 'Ravi Kumar',
                'consent_at' => now()->subDays(2),
                'submitted_at' => now()->subDays(1),
            ],
        );

        if ($app->directors()->count() === 0) {
            $app->directors()->createMany([
                ['name' => 'Ravi Kumar', 'pan' => 'BDRPK4567L', 'dob' => '1985-04-12', 'designation' => 'Director', 'shareholding_percent' => 60],
                ['name' => 'Sunita Devi', 'pan' => 'CUXPD8765M', 'dob' => '1988-09-30', 'designation' => 'Director', 'shareholding_percent' => 40],
            ]);
        }

        if ($app->documents()->count() === 0) {
            $dir = 'onboarding/'.$app->public_id;
            foreach (['pan_card', 'incorporation_certificate', 'address_proof', 'bank_statement', 'photo'] as $type) {
                $path = $dir.'/'.$type.'_demo.pdf';
                Storage::disk('local')->put($path, "%PDF-1.4\n% demo document for {$app->client_name} ({$type})\n%%EOF\n");
                $app->documents()->create([
                    'doc_type' => $type,
                    'original_name' => ucfirst(str_replace('_', ' ', $type)).'.pdf',
                    'path' => $path,
                    'mime' => 'application/pdf',
                    'size' => strlen(Storage::disk('local')->get($path)),
                    'verification_status' => 'pending',
                ]);
            }
        }

        if ($app->events()->count() === 0) {
            $app->logEvent('created', 'Business details saved', 'user', $user?->id);
            $app->logEvent('submitted', 'Submitted for review', 'user', $user?->id);
            $app->logEvent('review_started', null, 'admin', null);
        }
    }
}
