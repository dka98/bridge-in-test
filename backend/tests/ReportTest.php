<?php

namespace Tests;

use App\Models\Company;
use App\Models\MagicLink;
use App\Models\Report;
use App\Models\User;

class ReportTest extends TestCase
{
    use \Laravel\Lumen\Testing\DatabaseTransactions;

    private function createUserWithToken(string $token = null): User
    {
        $company = Company::create(['name' => 'Test Company']);
        $token = $token ?? str_repeat('a', 60);
        return User::create([
            'company_id' => $company->id,
            'name' => 'Manager',
            'email' => 'manager@test.com',
            'password' => 'password',
            'api_token' => $token,
        ]);
    }

    public function test_link_info_returns_company_name_for_valid_token(): void
    {
        $company = Company::create(['name' => 'Acme Corp']);
        $link = MagicLink::create([
            'company_id' => $company->id,
            'token' => 'valid-token-123',
            'name' => 'HR',
        ]);

        $this->get('/report/link/valid-token-123')
            ->seeStatusCode(200)
            ->seeJson(['company_name' => 'Acme Corp', 'link_name' => 'HR']);
    }

    public function test_link_info_returns_404_for_invalid_token(): void
    {
        $this->get('/report/link/invalid-token')
            ->seeStatusCode(404);
    }

    public function test_submit_creates_report_with_valid_token(): void
    {
        $company = Company::create(['name' => 'Acme']);
        $link = MagicLink::create([
            'company_id' => $company->id,
            'token' => 'submit-token-xyz',
            'name' => null,
        ]);

        $this->json('POST', '/report/submit', [
            'token' => 'submit-token-xyz',
            'subject' => 'Safety concern',
            'body' => 'Description here',
            'is_anonymous' => true,
        ])
            ->seeStatusCode(201)
            ->seeJsonStructure(['message', 'id']);

        $this->seeInDatabase('reports', [
            'magic_link_id' => $link->id,
            'subject' => 'Safety concern',
            'body' => 'Description here',
            'is_anonymous' => 1,
        ]);
    }

    public function test_submit_accepts_confidential_with_email(): void
    {
        $company = Company::create(['name' => 'Acme']);
        $link = MagicLink::create([
            'company_id' => $company->id,
            'token' => 'conf-token',
            'name' => null,
        ]);

        $this->json('POST', '/report/submit', [
            'token' => 'conf-token',
            'subject' => 'Feedback',
            'body' => 'Details',
            'is_anonymous' => false,
            'reporter_email' => 'whistle@example.com',
        ])->seeStatusCode(201);

        $this->seeInDatabase('reports', [
            'magic_link_id' => $link->id,
            'reporter_email' => 'whistle@example.com',
            'is_anonymous' => 0,
        ]);
    }

    public function test_submit_returns_404_for_invalid_token(): void
    {
        $this->json('POST', '/report/submit', [
            'token' => 'invalid',
            'subject' => 'X',
            'body' => 'Y',
        ])->seeStatusCode(404);
    }

    public function test_index_returns_only_reports_of_user_company(): void
    {
        $user = $this->createUserWithToken();
        $link1 = MagicLink::create([
            'company_id' => $user->company_id,
            'token' => MagicLink::generateToken(),
            'name' => 'L1',
        ]);
        Report::create([
            'magic_link_id' => $link1->id,
            'subject' => 'Our report',
            'body' => 'Body',
            'status' => 'pending',
        ]);

        $otherCompany = Company::create(['name' => 'Other']);
        $link2 = MagicLink::create([
            'company_id' => $otherCompany->id,
            'token' => MagicLink::generateToken(),
            'name' => 'L2',
        ]);
        Report::create([
            'magic_link_id' => $link2->id,
            'subject' => 'Other report',
            'body' => 'Other body',
            'status' => 'pending',
        ]);

        $response = $this->get('/reports', [
            'Authorization' => 'Bearer ' . $user->api_token,
        ])->response->getContent();

        $this->seeStatusCode(200);
        $data = json_decode($response, true);
        $this->assertCount(1, $data['data']);
        $this->assertEquals('Our report', $data['data'][0]['subject']);
    }

    public function test_show_returns_report_when_own_company(): void
    {
        $user = $this->createUserWithToken();
        $link = MagicLink::create([
            'company_id' => $user->company_id,
            'token' => MagicLink::generateToken(),
            'name' => 'L1',
        ]);
        $report = Report::create([
            'magic_link_id' => $link->id,
            'subject' => 'Detail report',
            'body' => 'Full body',
            'status' => 'pending',
        ]);

        $this->get('/reports/' . $report->id, [
            'Authorization' => 'Bearer ' . $user->api_token,
        ])
            ->seeStatusCode(200)
            ->seeJson(['subject' => 'Detail report', 'body' => 'Full body']);
    }

    public function test_show_returns_404_for_other_company_report(): void
    {
        $user = $this->createUserWithToken();
        $otherCompany = Company::create(['name' => 'Other']);
        $link = MagicLink::create([
            'company_id' => $otherCompany->id,
            'token' => MagicLink::generateToken(),
            'name' => 'L',
        ]);
        $report = Report::create([
            'magic_link_id' => $link->id,
            'subject' => 'Other',
            'body' => 'Body',
            'status' => 'pending',
        ]);

        $this->get('/reports/' . $report->id, [
            'Authorization' => 'Bearer ' . $user->api_token,
        ])->seeStatusCode(404);
    }

    public function test_update_status_updates_own_company_report(): void
    {
        $user = $this->createUserWithToken();
        $link = MagicLink::create([
            'company_id' => $user->company_id,
            'token' => MagicLink::generateToken(),
            'name' => 'L',
        ]);
        $report = Report::create([
            'magic_link_id' => $link->id,
            'subject' => 'S',
            'body' => 'B',
            'status' => 'pending',
        ]);

        $this->json('PATCH', '/reports/' . $report->id . '/status', ['status' => 'closed'], [
            'Authorization' => 'Bearer ' . $user->api_token,
        ])
            ->seeStatusCode(200)
            ->seeJson(['status' => 'closed']);

        $this->seeInDatabase('reports', ['id' => $report->id, 'status' => 'closed']);
    }

    public function test_reports_endpoints_require_auth(): void
    {
        $this->get('/reports')->seeStatusCode(401);
    }
}
