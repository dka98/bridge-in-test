<?php

namespace Tests;

use App\Models\Company;
use App\Models\MagicLink;
use App\Models\User;

class MagicLinkTest extends TestCase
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

    public function test_index_returns_empty_list_when_no_links(): void
    {
        $user = $this->createUserWithToken();

        $this->get('/magic-links', [
            'Authorization' => 'Bearer ' . $user->api_token,
        ])
            ->seeStatusCode(200)
            ->seeJson(['data' => []]);
    }

    public function test_store_creates_magic_link_and_returns_url(): void
    {
        $user = $this->createUserWithToken();

        $this->json('POST', '/magic-links', ['name' => 'HR Channel'], [
            'Authorization' => 'Bearer ' . $user->api_token,
        ])
            ->seeStatusCode(201)
            ->seeJsonStructure(['data' => ['id', 'token', 'company_id'], 'url']);

        $this->seeInDatabase('magic_links', ['company_id' => $user->company_id, 'name' => 'HR Channel']);
    }

    public function test_index_returns_only_links_of_user_company(): void
    {
        $user = $this->createUserWithToken();
        MagicLink::create([
            'company_id' => $user->company_id,
            'token' => MagicLink::generateToken(),
            'name' => 'My Link',
        ]);

        $otherCompany = Company::create(['name' => 'Other Co']);
        MagicLink::create([
            'company_id' => $otherCompany->id,
            'token' => MagicLink::generateToken(),
            'name' => 'Other Link',
        ]);

        $response = $this->get('/magic-links', [
            'Authorization' => 'Bearer ' . $user->api_token,
        ])->response->getContent();

        $this->seeStatusCode(200);
        $data = json_decode($response, true);
        $this->assertCount(1, $data['data']);
        $this->assertEquals('My Link', $data['data'][0]['name']);
    }

    public function test_show_returns_link_when_own_company(): void
    {
        $user = $this->createUserWithToken();
        $link = MagicLink::create([
            'company_id' => $user->company_id,
            'token' => MagicLink::generateToken(),
            'name' => 'My Link',
        ]);

        $this->get('/magic-links/' . $link->id, [
            'Authorization' => 'Bearer ' . $user->api_token,
        ])
            ->seeStatusCode(200)
            ->seeJson(['name' => 'My Link']);
    }

    public function test_show_returns_404_for_other_company_link(): void
    {
        $user = $this->createUserWithToken();
        $otherCompany = Company::create(['name' => 'Other']);
        $link = MagicLink::create([
            'company_id' => $otherCompany->id,
            'token' => MagicLink::generateToken(),
            'name' => 'Other Link',
        ]);

        $this->get('/magic-links/' . $link->id, [
            'Authorization' => 'Bearer ' . $user->api_token,
        ])->seeStatusCode(404);
    }

    public function test_destroy_deletes_own_link(): void
    {
        $user = $this->createUserWithToken();
        $link = MagicLink::create([
            'company_id' => $user->company_id,
            'token' => MagicLink::generateToken(),
            'name' => 'To Delete',
        ]);

        $this->delete('/magic-links/' . $link->id, [], [
            'Authorization' => 'Bearer ' . $user->api_token,
        ])->seeStatusCode(204);

        $this->notSeeInDatabase('magic_links', ['id' => $link->id]);
    }

    public function test_magic_link_endpoints_require_auth(): void
    {
        $this->get('/magic-links')->seeStatusCode(401);
        $this->json('POST', '/magic-links', [])->seeStatusCode(401);
    }
}
