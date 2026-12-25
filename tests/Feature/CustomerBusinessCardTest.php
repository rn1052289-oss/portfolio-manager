<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

final class CustomerBusinessCardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');
    }

    public function test_uploaded_card_is_stored_privately_and_shown_to_the_owner(): void
    {
        $customer = $this->createCustomerWithCard();

        Storage::disk('local')->assertExists($customer->business_card_front_path);
        $this->assertSame([], Storage::disk('public')->allFiles());

        $url = route('customers.business-card', [$customer, 'front']);

        $this->get(route('customers.show', $customer))->assertOk()->assertSee($url);
        $this->get(route('customers.edit', $customer))->assertOk()->assertSee($url);

        $response = $this->get($url)->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
    }

    public function test_card_is_not_shown_to_anyone_else(): void
    {
        $url = route('customers.business-card', [$this->createCustomerWithCard(), 'front']);

        $this->actingAs(User::factory()->create())->get($url)->assertForbidden();

        auth()->logout();
        $this->get($url)->assertRedirect(route('login'));
    }

    public function test_missing_card_returns_not_found(): void
    {
        $customer = $this->createCustomerWithCard();

        $this->get(route('customers.business-card', [$customer, 'back']))->assertNotFound();
        $this->get("/customers/{$customer->id}/business-card/other")->assertNotFound();

        // 保存先のフォルダの外を指すパスは、ファイルがあっても返さない。
        Storage::disk('local')->put('private/other.txt', 'secret');
        $customer->update(['business_card_back_path' => 'private/other.txt']);
        $this->get(route('customers.business-card', [$customer, 'back']))->assertNotFound();
    }

    public function test_card_file_is_deleted_with_the_customer(): void
    {
        $customer = $this->createCustomerWithCard();

        $this->delete(route('customers.destroy', $customer))->assertRedirect();

        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    private function createCustomerWithCard(): Customer
    {
        $this->actingAs(User::factory()->create())
            ->post(route('customers.store'), [
                'name' => '株式会社サンプル',
                'business_card_front' => UploadedFile::fake()->image('card.png', 910, 550),
            ])
            ->assertSessionHasNoErrors();

        return Customer::query()->sole();
    }
}
