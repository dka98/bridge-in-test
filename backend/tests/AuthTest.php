<?php

namespace Tests;

use App\Models\Company;
use App\Models\User;

class AuthTest extends TestCase
{
    use \Laravel\Lumen\Testing\DatabaseTransactions;

    public function test_register_creates_company_and_user_and_returns_token(): void
    {
        $this->json('POST', '/auth/register', [
            'name' => 'Jane Manager',
            'email' => 'jane@company.com',
            'password' => 'password123',
            'company_name' => 'Acme Corp',
        ])
            ->seeStatusCode(201)
            ->seeJsonStructure(['user' => ['id', 'name', 'email', 'company_id'], 'token']);

        $this->seeInDatabase('companies', ['name' => 'Acme Corp']);
        $this->seeInDatabase('users', ['email' => 'jane@company.com', 'name' => 'Jane Manager']);
    }

    public function test_register_requires_valid_email_and_unique(): void
    {
        $company = Company::create(['name' => 'Existing Co']);
        User::create([
            'company_id' => $company->id,
            'name' => 'Existing',
            'email' => 'existing@company.com',
            'password' => 'secret',
            'api_token' => null,
        ]);

        $this->json('POST', '/auth/register', [
            'name' => 'Test',
            'email' => 'existing@company.com',
            'password' => 'password123',
            'company_name' => 'Co',
        ])->seeStatusCode(422);

        $this->json('POST', '/auth/register', [
            'name' => 'Test',
            'email' => 'not-an-email',
            'password' => 'password123',
            'company_name' => 'Co',
        ])->seeStatusCode(422);
    }

    public function test_login_returns_token_for_valid_credentials(): void
    {
        $company = Company::create(['name' => 'Test Co']);
        User::create([
            'company_id' => $company->id,
            'name' => 'Jane',
            'email' => 'jane@company.com',
            'password' => 'secret123', // mutator hashes it
            'api_token' => null,
        ]);

        $this->json('POST', '/auth/login', [
            'email' => 'jane@company.com',
            'password' => 'secret123',
        ])
            ->seeStatusCode(200)
            ->seeJsonStructure(['user', 'token'])
            ->seeJson(['email' => 'jane@company.com']);
    }

    public function test_login_returns_401_for_invalid_credentials(): void
    {
        $this->json('POST', '/auth/login', [
            'email' => 'nobody@company.com',
            'password' => 'wrong',
        ])->seeStatusCode(401);
    }

    public function test_me_returns_user_when_authenticated(): void
    {
        $company = Company::create(['name' => 'Acme']);
        User::create([
            'company_id' => $company->id,
            'name' => 'Jane',
            'email' => 'jane@acme.com',
            'password' => 'secret',
            'api_token' => 'test-token-60-chars-long-enough-for-validation',
        ]);

        $this->get('/auth/me', [
            'Authorization' => 'Bearer test-token-60-chars-long-enough-for-validation',
        ])
            ->seeStatusCode(200)
            ->seeJson(['email' => 'jane@acme.com']);
    }

    public function test_me_returns_401_without_token(): void
    {
        $this->get('/auth/me')->seeStatusCode(401);
    }
}
