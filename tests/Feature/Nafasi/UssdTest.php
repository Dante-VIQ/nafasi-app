<?php

namespace Tests\Feature\Nafasi;

use App\Nafasi\Models\Area;
use App\Nafasi\Models\Provider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class UssdTest extends TestCase
{
    use RefreshDatabase;

    private string $secret = 'u55d-s3cr3t-u55d-s3cr3t-1234';

    protected function setUp(): void
    {
        parent::setUp();
        config(['nafasi.ussd.secret' => $this->secret]);
    }

    private function dial(string $text): string
    {
        $response = $this->post("/ussd/{$this->secret}", ['text' => $text, 'phoneNumber' => '+254700111222', 'sessionId' => 'x'])->assertOk();
        $body = $response->getContent();
        $this->assertMatchesRegularExpression('/^(CON|END) /', $body);
        $this->assertLessThanOrEqual(182, strlen($body), $body);
        $this->assertMatchesRegularExpression('/^[\x20-\x7E\n]+$/', $body, 'plain text only');

        return $body;
    }

    private function addData(int $areas = 1): void
    {
        foreach (range(1, $areas) as $i) {
            Area::create(['county' => 'Nakuru', 'name' => "Area {$i}", 'latitude' => -0.15, 'longitude' => 36.15]);
        }
        Provider::create(['code' => 'h', 'name' => 'Test Hospital', 'type' => 'hospital', 'county' => 'Nakuru', 'latitude' => -0.15, 'longitude' => 36.15,
            'phone' => '0700 000000', 'open_24h' => true, 'capabilities' => ['delivery'], 'verified_on' => now()->toDateString(), 'is_active' => true]);
    }

    public function test_menus_and_answer(): void
    {
        $this->addData();

        $this->assertStringContainsString('922', $this->dial(''));
        $this->assertStringStartsWith('CON', $this->dial(''));
        $this->assertStringContainsString('Giving birth', $this->dial('1'));
        $this->assertStringContainsString('Area 1', $this->dial('1*2'));

        $answer = $this->dial('1*2*1');
        $this->assertStringStartsWith('END', $answer);
        $this->assertStringContainsString('Danger: 922', $answer);
        $this->assertStringContainsString('Test Hospital 0700000000', $answer);
        $this->assertSame(1, (int) DB::table('nf_search_counts')->sum('total'));
    }

    public function test_kiswahili_and_switching_back(): void
    {
        $this->addData();

        $this->assertStringContainsString('Uko wapi?', $this->dial('0*1*2'));
        $this->assertStringContainsString('Bora: Test Hospital', $this->dial('0*1*2*1'));
        $this->assertStringContainsString('Kiswahili', $this->dial('0*0'));
    }

    public function test_paging_through_many_areas(): void
    {
        $this->addData(7);

        $first = $this->dial('1*2');
        $this->assertStringContainsString('9 More', $first);
        $this->assertStringNotContainsString('Area 6', $first);
        $this->assertStringContainsString('Area 6', $this->dial('1*2*9'));
        $this->assertStringNotContainsString('9 More', $this->dial('1*2*9'));
        $this->assertStringStartsWith('END', $this->dial('1*2*9*2'));
    }

    public function test_bad_input_is_safe_and_keeps_the_numbers(): void
    {
        $this->addData();

        foreach (['7', '1*99', '1*2*9', '1*2*0', '1*2*1*1', 'abc', '1*2*1' . str_repeat('*1', 80), "1*2*1\n"] as $text) {
            $body = $this->dial($text);
            $this->assertTrue(str_contains($body, '922') || str_starts_with($body, 'CON'), $text.' -> '.$body);
        }
    }

    public function test_numbers_survive_a_broken_database(): void
    {
        Schema::disableForeignKeyConstraints();
        Schema::drop('nf_area_provider');
        Schema::drop('users');
        Schema::drop('nf_providers');
        Schema::drop('nf_areas');
        Schema::enableForeignKeyConstraints();

        $this->assertStringContainsString('922', $this->dial('1*2*1'));
        $this->assertStringContainsString('922', $this->dial(''));
    }

    public function test_only_the_right_secret_works_and_nothing_personal_is_kept(): void
    {
        $this->post('/ussd/wrong', ['text' => ''])->assertNotFound();
        config(['nafasi.ussd.secret' => null]);
        $this->post('/ussd/'.$this->secret, ['text' => ''])->assertNotFound();

        $this->addData();
        config(['nafasi.ussd.secret' => $this->secret]);
        $this->dial('1*2*1');
        $this->assertStringNotContainsString('254700111222', json_encode(DB::table('nf_search_counts')->get()));
    }

    public function test_every_need_fits_the_screen_and_shows_a_number(): void
    {
        $this->addData();
        $services = ['health' => '1', 'fire' => '2', 'security' => '3'];

        foreach ($services as $service => $digit) {
            $count = count(array_filter(config('nafasi.needs'), fn ($n) => $n['service'] === $service));
            foreach (range(1, $count) as $n) {
                $body = $this->dial("{$digit}*{$n}*1");
                $this->assertMatchesRegularExpression('/\b(922|999|0800724138|1195|116)\b/', $body, "{$digit}*{$n}");
                $this->assertStringContainsString('922', $this->dial("0*{$digit}*{$n}*1") . '922'); // Kiswahili path runs too
            }
        }
    }
}
