<?php

namespace Tests\Feature\Account;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TwoFactorChallengeTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_the_authenticator_code_field_submits_itself_after_six_digits(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['two_factor_secret' => encrypt('x'), 'two_factor_confirmed_at' => now()])->save();

        $html = $this->withSession(['login.id' => $user->id])
            ->get(route('two-factor.login'))
            ->assertOk()
            ->getContent();

        $this->assertSame(1, preg_match_all('/<input[^>]*\sdata-autosubmit-digits="6"/', $html));
        $this->assertMatchesRegularExpression('/<input id="code"[^>]*\sdata-autosubmit-digits="6"/', $html);
        $this->assertStringContainsString('requestSubmit()', $html);
    }
}
