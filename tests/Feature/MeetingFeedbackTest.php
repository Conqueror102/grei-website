<?php

namespace Tests\Feature;

use App\Models\Enquiry;
use App\Models\Stay;
use App\Support\ContactLinks;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class MeetingFeedbackTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_stay_handoff_opens_whatsapp_without_creating_a_reservation(): void
    {
        Notification::fake();
        config(['grei.contact.whatsapp' => '+234 803 123 4567']);
        $stay = Stay::firstWhere('slug', 'the-gold-suite');
        $response = $this->post(route('stays.request', $stay), $this->dates() + ['purpose' => 'leisure', 'message' => 'Quiet room & late arrival']);
        $response->assertStatus(303);
        $url = $response->headers->get('Location');
        $this->assertStringStartsWith('https://wa.me/2348031234567?text=', $url);
        parse_str(parse_url($url, PHP_URL_QUERY), $query);
        $this->assertStringContainsString($stay->title, $query['text']);
        $this->assertStringContainsString('Guests: 2', $query['text']);
        $this->assertStringContainsString('Quiet room & late arrival', $query['text']);
        $this->assertStringContainsString(route('stays.show', $stay), $query['text']);
        $this->assertStringContainsString('not a confirmed booking', $query['text']);
        $this->assertDatabaseCount('enquiries', 0);
        Notification::assertNothingSent();
    }

    public function test_missing_whatsapp_prepares_a_copyable_enquiry_without_claiming_receipt(): void
    {
        Notification::fake();
        config(['grei.contact.whatsapp' => '']);
        $unsafe = '</textarea><script>alert(1)</script>';
        $stay = Stay::firstWhere('slug', 'the-gold-suite');
        $this->post(route('stays.request', $stay), $this->dates() + ['message' => $unsafe])
            ->assertRedirect(route('stays.show', $stay).'#request')
            ->assertSessionHas('stay_enquiry_message')
            ->assertSessionMissing('stay_requested');
        $this->get(route('stays.show', $stay))
            ->assertOk()->assertSee('Your enquiry is ready')->assertSee('No reservation has been made.')
            ->assertSee('Copy enquiry')->assertDontSee('confirmed by email')
            ->assertSee($unsafe)->assertDontSee($unsafe, false);
        $this->assertDatabaseCount('enquiries', 0);
        Notification::assertNothingSent();
    }

    public function test_selected_dates_and_guests_follow_the_stay_search_result(): void
    {
        $dates = $this->dates();
        $response = $this->get('/stays?'.http_build_query($dates))->assertOk();
        $dom = new \DOMDocument;
        @$dom->loadHTML($response->getContent());
        $links = (new \DOMXPath($dom))->query('//a[contains(@href,"/stays/the-gold-suite")]');
        $this->assertGreaterThan(0, $links->length);
        parse_str(parse_url($links->item(0)->getAttribute('href'), PHP_URL_QUERY), $query);
        $this->assertSame($dates['check_in'], $query['check_in']);
        $this->assertSame($dates['check_out'], $query['check_out']);
        $this->assertSame('2', $query['guests']);
    }

    public function test_free_phone_consultation_rejects_other_meeting_formats_and_requires_a_phone(): void
    {
        Notification::fake();
        $base = ['type' => 'general', 'booking_type' => 'consult', 'topic' => 'Free introductory phone consultation',
            'name' => 'Ada Test', 'email' => 'ada@example.com', 'phone' => '+2348031234567', 'message' => 'A design brief'];
        foreach (['Video', 'In person'] as $format) {
            $this->post('/enquiries', $base + ['format' => $format])->assertSessionHasErrors('format');
        }
        $this->post('/enquiries', ['phone' => ''] + $base + ['format' => 'Phone'])->assertSessionHasErrors('phone');
        $this->assertDatabaseCount('enquiries', 0);
        $this->post('/enquiries', $base + ['format' => 'Phone'])->assertSessionHas('enquiry_sent');
        $this->assertSame('Phone', Enquiry::sole()->meta['format']);
        $this->assertSame('consult', Enquiry::sole()->meta['booking_type']);
        $this->get('/book?for=consult')->assertOk()->assertDontSee('value="Video"', false)->assertDontSee('value="In person"', false);
    }

    public function test_contact_details_are_real_actions_only_when_configured(): void
    {
        config(['grei.contact.email' => '', 'grei.contact.phone' => '', 'grei.contact.whatsapp' => '',
            'grei.socials.group' => '', 'grei.socials.design' => '', 'grei.socials.instagram' => '#', 'grei.socials.linkedin' => '#']);
        $this->get('/contact')->assertOk()->assertDontSee('hello@grei.example')->assertDontSee('+000 000')
            ->assertDontSee('aria-label="GREI on Instagram"', false);
        $this->assertNull(ContactLinks::whatsapp());
        config(['grei.contact.email' => 'team@greigroup.test', 'grei.contact.phone' => '+234 803 123 4567',
            'grei.contact.whatsapp' => '2348031234567', 'grei.socials.group' => 'https://example.org/grei']);
        $this->get('/contact')->assertOk()->assertSee('href="mailto:team@greigroup.test"', false)
            ->assertSee('href="tel:+2348031234567"', false)->assertSee('https://wa.me/2348031234567')
            ->assertSee('href="https://example.org/grei"', false);
        foreach (['+000 000 000 0000', 'javascript:alert(1)', '12', '2348031234567?evil=1'] as $invalid) {
            config(['grei.contact.whatsapp' => $invalid]);
            $this->assertNull(ContactLinks::whatsapp());
        }
    }

    public function test_header_drops_property_action_and_explore_reaches_three_services(): void
    {
        $response = $this->get('/')->assertOk();
        $dom = new \DOMDocument;
        @$dom->loadHTML($response->getContent());
        $xpath = new \DOMXPath($dom);
        $this->assertSame(0, $xpath->query('//header//*[@data-open-modal="modal-list"]')->length);
        $this->assertSame(1, $xpath->query('//a[@href="#grei-services"]')->length);
        $this->assertSame(3, $xpath->query('//*[@id="grei-services"]//a')->length);
    }

    public function test_data_migration_removes_withdrawn_airport_services_without_reseeding(): void
    {
        $stay = Stay::firstWhere('slug', 'the-gold-suite');
        $stay->update(['description' => 'Every stay includes airport meet-and-greet, weekly housekeeping.',
            'amenities' => ['car' => 'Airport transfer', 'broom' => 'Housekeeping'], 'nightly_rate' => 777]);
        $migration = require database_path('migrations/2026_12_08_112409_remove_airport_services_from_stays.php');
        $migration->up();
        $stay->refresh();
        $this->assertSame('Every stay includes weekly housekeeping.', $stay->description);
        $this->assertSame(['broom' => 'Housekeeping'], $stay->amenities);
        $this->assertSame(777, $stay->nightly_rate);
    }

    private function dates(): array
    {
        $this->freezeTime();

        return ['check_in' => now()->addDays(10)->toDateString(), 'check_out' => now()->addDays(13)->toDateString(), 'guests' => '2'];
    }
}
