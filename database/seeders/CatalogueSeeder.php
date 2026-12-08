<?php

namespace Database\Seeders;

use App\Models\ApiCategory;
use App\Models\ApiService;
use Illuminate\Database\Seeder;

class CatalogueSeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            [
                'name' => 'KYC & Identity',
                'slug' => 'kyc-identity',
                'icon' => '🪪',
                'description' => 'Individual identity verification — PAN, Aadhaar-authorised, driving licence and vehicle RC.',
                'sort_order' => 1,
                'services' => [
                    ['PAN Verification', 'pan-verify', '/v1/kyc/pan/verify', 5.00, 'Verify PAN number, status and name match against Income Tax records.'],
                    ['Aadhaar Verification (Authorised)', 'aadhaar-verify', '/v1/kyc/aadhaar/verify', 12.00, 'Aadhaar XML/offline eKYC verification with resident consent.'],
                    ['GSTIN Verification', 'gstin-verify', '/v1/kyc/gstin/verify', 8.00, 'Validate GSTIN format, registration status and legal name.'],
                    ['CIN Lookup', 'cin-lookup', '/v1/kyc/cin/lookup', 6.00, 'Company Identification Number details from MCA records.'],
                    ['Udyam Verification', 'udyam-verify', '/v1/kyc/udyam/verify', 7.00, 'Verify Udyam/MSME registration certificate.'],
                    ['Driving Licence Verification', 'dl-verify', '/v1/kyc/dl/verify', 9.00, 'Validate driving licence number, status and validity.'],
                    ['Vehicle RC Verification', 'vehicle-rc-verify', '/v1/kyc/vehicle/rc/verify', 10.00, 'Registration certificate lookup for vehicle ownership checks.'],
                ],
            ],
            [
                'name' => 'Business Verification',
                'slug' => 'business-verification',
                'icon' => '🏢',
                'description' => 'Verify companies, bank accounts and business identifiers.',
                'sort_order' => 2,
                'services' => [
                    ['Company Verification', 'company-verify', '/v1/business/company/verify', 15.00, 'Verify a company by CIN with incorporation and status details.'],
                    ['GST Search', 'gst-search', '/v1/business/gst/search', 10.00, 'Search GST registrations by legal name or PAN.'],
                    ['Bank Account Verification', 'bank-account-verify', '/v1/business/bank/verify', 12.00, 'Penny-drop verification of bank account number and IFSC.'],
                    ['IFSC Lookup', 'ifsc-lookup', '/v1/business/ifsc/lookup', 2.00, 'Bank branch details for any IFSC code.'],
                    ['MSME Verification', 'msme-verify', '/v1/business/msme/verify', 7.00, 'Verify Udyam certificate authenticity.'],
                ],
            ],
            [
                'name' => 'Tax & Compliance',
                'slug' => 'tax-compliance',
                'icon' => '🧾',
                'description' => 'GST status, e-invoicing, TDS and income tax compliance checks.',
                'sort_order' => 3,
                'services' => [
                    ['GST Return Status', 'gst-status', '/v1/tax/gst/status', 8.00, 'Latest GSTR-1/GSTR-3B filing status for a GSTIN.'],
                    ['E-Invoice IRN Generation', 'e-invoice-irn', '/v1/tax/einvoice/irn', 5.00, 'Generate IRN for B2B invoices via the GST e-invoice portal.'],
                    ['TDS Verification', 'tds-verify', '/v1/tax/tds/verify', 6.00, 'Verify TAN and TDS deduction records.'],
                    ['Income Tax Return Status', 'itr-status', '/v1/tax/itr/status', 25.00, 'Check ITR filing status for a PAN (with consent).'],
                ],
            ],
            [
                'name' => 'Communication',
                'slug' => 'communication',
                'icon' => '💬',
                'description' => 'Transactional SMS, email and WhatsApp delivery APIs.',
                'sort_order' => 4,
                'services' => [
                    ['Transactional SMS', 'sms-send', '/v1/comms/sms/send', 0.15, 'Send transactional SMS over DLT-registered sender IDs.'],
                    ['Email Send', 'email-send', '/v1/comms/email/send', 0.20, 'Deliver transactional emails with tracking.'],
                    ['WhatsApp Message', 'whatsapp-send', '/v1/comms/whatsapp/send', 0.35, 'Send WhatsApp templates where user consent exists.'],
                ],
            ],
        ];

        foreach ($categories as $i => $cat) {
            $category = ApiCategory::firstOrCreate(
                ['slug' => $cat['slug']],
                [
                    'name' => $cat['name'],
                    'icon' => $cat['icon'],
                    'description' => $cat['description'],
                    'sort_order' => $cat['sort_order'],
                    'status' => 'active',
                ],
            );

            foreach ($cat['services'] as [$name, $slug, $endpoint, $price, $docs]) {
                ApiService::firstOrCreate(
                    ['slug' => $slug],
                    [
                        'name' => $name,
                        'category_id' => $category->id,
                        'endpoint' => $endpoint,
                        'method' => 'POST',
                        'status' => 'enabled',
                        'base_price' => $price,
                        'version' => '1.0',
                        'documentation' => $docs,
                        'is_billable_on_failure' => false,
                        'idempotency_required' => true,
                        'request_schema' => ['type' => 'object', 'required' => ['consent']],
                        'response_schema' => ['type' => 'object', 'properties' => ['success' => 'boolean', 'request_id' => 'string', 'data' => 'object']],
                    ],
                );
            }
        }
    }
}
