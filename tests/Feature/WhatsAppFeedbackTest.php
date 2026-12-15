<?php

namespace Tests\Feature;

use App\Models\Enquiry;
use App\Models\SitePage;
use App\Models\SiteSetting;
use App\Notifications\NewEnquiry;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class WhatsAppFeedbackTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_forms_have_separate_destinations_and_stays_menu_links(): void
    {
        $home = $this->get('/')->assertOk();
        $xpath = $this->xpath($home->getContent());
        $links = $xpath->query('//nav[@aria-label="Primary Navigation"]//div[@data-dropdown][button/span[text()="Stays"]]//a');
        $this->assertSame(2, $links->length);
        $this->assertSame(route('stays.index'), $links->item(0)->getAttribute('href'));
        $this->assertSame(route('stays.list-property'), $links->item(1)->getAttribute('href'));
        $this->get('/book?for=list')->assertStatus(301)->assertRedirect(route('sell-rent'));
        $this->get(route('stays.list-property'))->assertOk()->assertSee('name="proposed_nightly_rate"', false);
    }

    #[TestWith(['yes'])]
    #[TestWith(['no'])]
    public function test_stays_owner_submission_is_stored_notified_and_confirmed(string $management): void
    {
        Notification::fake();
        config(['grei.enquiries_to' => 'team@greigroup.test', 'grei.currency.code' => 'USD']);
        $this->from(route('stays.list-property'))->post('/enquiries', $this->ownerPayload() + [
            'property_management' => $management, 'status' => 'closed', 'proposed_rate_currency' => 'BTC',
        ])->assertRedirect(route('stays.list-property'))->assertSessionHas('enquiry_flow', 'stay-list');

        $enquiry = Enquiry::sole();
        $this->assertSame('stay_owner', $enquiry->type);
        $this->assertSame('new', $enquiry->status);
        $this->assertSame('GREI Stays property submission', $enquiry->topic);
        $this->assertNull($enquiry->message);
        $this->assertSame('Apartment', $enquiry->meta['property_type']);
        $this->assertSame('250.50', $enquiry->meta['proposed_nightly_rate']);
        $this->assertSame('USD', $enquiry->meta['proposed_rate_currency']);
        $this->assertSame($management, $enquiry->meta['property_management']);
        $this->assertDatabaseCount('stays', 0);
        Notification::assertSentOnDemand(NewEnquiry::class);
        $this->get(route('stays.list-property'))->assertOk()->assertSee('Thank you for your interest in GREI Stays.')
            ->assertSee('Our team will review your submission and respond within 24–48 business hours.');
    }

    public function test_stays_owner_submission_requires_contact_and_property_details(): void
    {
        Notification::fake();
        $this->post('/enquiries', ['type' => 'stay_owner', 'booking_type' => 'stay-list'])
            ->assertSessionHasErrors(['name', 'email', 'phone', 'location', 'property_type', 'proposed_nightly_rate', 'property_management']);
        $this->assertDatabaseCount('enquiries', 0);
        Notification::assertNothingSent();
    }

    #[TestWith(['phone', 'invalid', 'phone'])]
    #[TestWith(['property_type', 'Commercial', 'property_type'])]
    #[TestWith(['proposed_nightly_rate', '-1', 'proposed_nightly_rate'])]
    #[TestWith(['proposed_nightly_rate', '250.501', 'proposed_nightly_rate'])]
    #[TestWith(['property_management', 'maybe', 'property_management'])]
    #[TestWith(['booking_type', 'call', 'booking_type'])]
    public function test_stays_owner_rejects_invalid_details(string $field, string $value, string $error): void
    {
        Notification::fake();
        $this->post('/enquiries', [$field => $value] + $this->ownerPayload() + ['property_management' => 'yes'])
            ->assertSessionHasErrors($error);
        $this->assertDatabaseCount('enquiries', 0);
        Notification::assertNothingSent();
    }

    public function test_sell_rent_form_has_only_approved_choices_and_scheduling_last(): void
    {
        $response = $this->get(route('sell-rent'))->assertOk()->assertSee('Submit Property Enquiry')
            ->assertDontSee('Host as GREI Stays')->assertDontSee('Not sure yet')->assertDontSee('Short stay')
            ->assertDontSee('value="Any time"', false);
        $xpath = $this->xpath($response->getContent());
        $form = '//form[input[@name="booking_type" and @value="list"]]';
        $legends = $xpath->query($form.'/fieldset/legend');
        $this->assertSame(3, $legends->length);
        $this->assertStringContainsString('About the property', $legends->item(0)->textContent);
        $this->assertStringContainsString('Your details', $legends->item(1)->textContent);
        $this->assertStringContainsString('Schedule a consultation', $legends->item(2)->textContent);
        $this->assertSame(1, $xpath->query($form.'//input[@name="phone" and @required]')->length);
        $this->assertSame(2, $xpath->query($form.'//input[@name="interests[]"]')->length);
        $this->assertSame(3, $xpath->query($form.'//select[@name="property_type"]/option')->length);
    }

    #[TestWith(['Sell'])]
    #[TestWith(['Rent'])]
    public function test_sell_rent_enquiry_is_stored_and_confirmed(string $interest): void
    {
        Notification::fake();
        config(['grei.enquiries_to' => 'team@greigroup.test']);
        $this->from(route('sell-rent'))->post('/enquiries', ['interests' => [$interest]] + $this->listingPayload())
            ->assertRedirect(route('sell-rent'))->assertSessionHas('enquiry_flow', 'list');
        $enquiry = Enquiry::sole();
        $this->assertSame('general', $enquiry->type);
        $this->assertSame('Sell & Rent property enquiry', $enquiry->topic);
        $this->assertSame($interest, $enquiry->meta['interests']);
        $this->assertSame('Residential', $enquiry->meta['property_type']);
        Notification::assertSentOnDemand(NewEnquiry::class);
        $this->get(route('sell-rent'))->assertOk()->assertSee('Request received')->assertSee('24–48 business hours');
    }

    #[TestWith(['phone', '', 'phone'])]
    #[TestWith(['location', '', 'location'])]
    #[TestWith(['property_type', 'Short stay', 'property_type'])]
    #[TestWith(['interests', ['Host as GREI Stays'], 'interests.0'])]
    #[TestWith(['interests', ['Not sure yet'], 'interests.0'])]
    #[TestWith(['interests', ['Sell', 'Rent'], 'interests'])]
    #[TestWith(['timeline', 'Any time', 'timeline'])]
    public function test_sell_rent_rejects_removed_options_and_missing_required_details(string $field, mixed $value, string $error): void
    {
        Notification::fake();
        $this->post('/enquiries', [$field => $value] + $this->listingPayload())->assertSessionHasErrors($error);
        $this->assertDatabaseCount('enquiries', 0);
        Notification::assertNothingSent();
    }

    public function test_stays_does_not_confirm_a_different_form_submission(): void
    {
        $this->withSession(['enquiry_sent' => true, 'enquiry_flow' => 'list'])->get(route('stays.list-property'))
            ->assertOk()->assertDontSee('Thank you for your interest in GREI Stays.')->assertSee('name="proposed_nightly_rate"', false);
    }

    public function test_company_hero_has_no_call_button_and_only_configured_social_links_render(): void
    {
        $response = $this->get('/about')->assertOk();
        $xpath = $this->xpath($response->getContent());
        $this->assertSame(0, $xpath->query('//main//*[@id="top"]//*[@data-open-modal="modal-call"]')->length);
        $response->assertSee('https://www.instagram.com/grei_group/')->assertSee('https://www.instagram.com/grei_design/')
            ->assertDontSee('aria-label="GREI on TikTok"', false);
        config(['grei.socials.tiktok' => 'https://www.tiktok.com/@grei-test']);
        $this->get('/contact')->assertOk()->assertSee('https://www.tiktok.com/@grei-test');
    }

    public function test_saved_copy_is_corrected_without_overwriting_custom_content_or_social_urls(): void
    {
        $page = SitePage::where('slug', 'book')->firstOrFail();
        $page->update(['content' => [
            'consult_009' => 'Selling, letting, or placing your home into GREI Stays? Book a valuation and an advisor will visit, assess and advise on the best route.',
            'consult_020' => 'Our custom owner introduction.',
            'copy_001' => 'We respond within one working day.',
        ], 'draft_data' => ['content' => ['consult_021' => 'An advisor assesses the property and the market around it.']]]);
        SiteSetting::findOrFail(1)->update(['data' => ['socials.group' => '', 'socials.design' => 'https://example.org/custom-design']]);
        $migration = require database_path('migrations/2026_12_11_110947_apply_whatsapp_website_feedback.php');
        $migration->up();
        $page->refresh();
        $this->assertSame('Whether you’re looking to sell or lease your property, our team is here to guide you through the process.', $page->content['consult_009']);
        $this->assertSame('Our custom owner introduction.', $page->content['consult_020']);
        $this->assertSame('We respond within 24–48 business hours.', $page->content['copy_001']);
        $this->assertSame('Our team reviews your submission and arranges an assessment to discuss pricing, market conditions and the next steps.', $page->draft_data['content']['consult_021']);
        $this->assertSame(2, $page->lock_version);
        $settings = SiteSetting::findOrFail(1)->data;
        $this->assertSame('https://www.instagram.com/grei_group/', $settings['socials.group']);
        $this->assertSame('https://example.org/custom-design', $settings['socials.design']);
    }

    private function ownerPayload(): array
    {
        return ['type' => 'stay_owner', 'booking_type' => 'stay-list', 'name' => 'Ada Owner', 'email' => 'ada@example.com',
            'phone' => '+2348031234567', 'location' => 'Ikoyi, Lagos', 'property_type' => 'Apartment', 'proposed_nightly_rate' => '250.50'];
    }

    private function listingPayload(): array
    {
        return ['type' => 'general', 'booking_type' => 'list', 'name' => 'Ada Owner', 'email' => 'ada@example.com',
            'phone' => '+2348031234567', 'location' => 'Ikoyi, Lagos', 'property_type' => 'Residential', 'interests' => ['Sell'],
            'message' => 'A three-bedroom home.', 'timeline' => 'Morning · 9–12', 'format' => 'Phone'];
    }

    private function xpath(string $html): DOMXPath
    {
        $dom = new DOMDocument;
        @$dom->loadHTML('<?xml encoding="UTF-8">'.$html);

        return new DOMXPath($dom);
    }
}
