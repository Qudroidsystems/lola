<?php

namespace Tests\Feature;

use App\Http\Controllers\Auth\GoogleController;
use App\Models\Category;
use App\Models\LoginActivity;
use App\Models\Order;
use App\Models\Product;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use App\Services\CartService;
use App\Services\OrderService;
use App\Support\Store;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AccountsCurrencyUploadsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $customer;
    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();
        Role::create(['name' => 'Super Admin']);
        $this->admin = User::create(['name' => 'Ada Admin', 'email' => 'admin@test.com', 'password' => Hash::make('secret123')]);
        $this->admin->assignRole('Super Admin');
        $this->customer = User::create(['name' => 'Chi Customer', 'email' => 'chi@test.com', 'password' => Hash::make('secret123'), 'role' => 'user']);

        $cat = Category::create(['name' => 'Rings', 'status' => 'published', 'description' => 'x']);
        $this->product = Product::create([
            'name' => 'Gold Ring', 'sku' => 'GR-1', 'status' => 'Published', 'stock' => 5, 'stock_alert' => 2,
            'base_price' => 31000, 'sale_price' => 0, 'cost_price' => 5000,
        ]);
        $this->product->categories()->attach($cat->id);
        Setting::putMany(['currency' => 'NGN', 'shipping_fee' => 1500, 'free_shipping_threshold' => 0, 'cod_enabled' => '1']);
    }

    // ------------------------------------------------------------------ sign-ins

    public function test_staff_cannot_sign_in_on_the_shop_and_customers_cannot_sign_in_on_the_admin(): void
    {
        $this->post('/login', ['email' => 'admin@test.com', 'password' => 'secret123'])
            ->assertSessionHasErrors(['email' => 'This is a staff account. Please sign in on the admin login page instead.']);
        $this->assertGuest('web');
        $this->assertGuest('admin');

        $this->post('/admin/login', ['email' => 'chi@test.com', 'password' => 'secret123'])->assertSessionHasErrors('email');
        $this->assertGuest('admin');

        $this->assertDatabaseHas('login_activities', ['email' => 'admin@test.com', 'area' => 'shop', 'status' => 'blocked', 'account' => 'admin']);
        $this->assertDatabaseHas('login_activities', ['email' => 'chi@test.com', 'area' => 'admin', 'status' => 'blocked', 'account' => 'customer']);
    }

    public function test_admin_and_customer_sessions_are_independent(): void
    {
        $this->post('/admin/login', ['email' => 'admin@test.com', 'password' => 'secret123'])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($this->admin, 'admin');
        $this->assertGuest('web');

        // The shop sees a guest (plus a "you're signed in to the admin" bar), not the admin.
        $this->get('/')->assertOk()->assertSee('Signed in to the <b>admin</b>', false)->assertSee('as a guest');
        $this->get('/account')->assertRedirect('/login');

        // Signing in as a customer in the same browser keeps the admin session.
        $this->post('/login', ['email' => 'chi@test.com', 'password' => 'secret123'])->assertRedirect(route('account'));
        $this->assertAuthenticatedAs($this->customer, 'web');
        $this->assertAuthenticatedAs($this->admin, 'admin');
        $this->get('/account')->assertOk()->assertSee('Chi Customer');
        $this->get('/dashboard')->assertOk();

        // Signing out of the shop leaves the admin signed in, and vice versa.
        $this->post('/logout')->assertRedirect(route('home'));
        $this->assertGuest('web');
        $this->assertAuthenticatedAs($this->admin, 'admin');
        $this->get('/dashboard')->assertOk();

        $this->post('/admin/logout')->assertRedirect(route('admin.login'));
        $this->assertGuest('admin');
        $this->get('/dashboard')->assertRedirect('/admin/login');
    }

    public function test_a_staff_account_in_a_shop_session_is_signed_out(): void
    {
        // e.g. a session created before the sign-ins were separated
        $this->actingAs($this->admin, 'web')->get('/account')->assertRedirect('/login');
        $this->assertGuest('web');
    }

    public function test_customer_who_becomes_non_staff_loses_admin_access(): void
    {
        $this->actingAs($this->customer, 'admin')->get('/dashboard')->assertRedirect(route('admin.login'));
        $this->assertGuest('admin');
    }

    public function test_login_activity_is_recorded_and_shown_to_admins(): void
    {
        $this->post('/login', ['email' => 'chi@test.com', 'password' => 'wrong-pass']);
        $this->post('/login', ['email' => 'chi@test.com', 'password' => 'secret123']);
        $this->post('/admin/login', ['email' => 'admin@test.com', 'password' => 'secret123']);

        $this->assertDatabaseHas('login_activities', ['email' => 'chi@test.com', 'area' => 'shop', 'status' => 'failed']);
        $this->assertDatabaseHas('login_activities', ['user_id' => $this->customer->id, 'area' => 'shop', 'status' => 'success', 'account' => 'customer', 'method' => 'password']);
        $this->assertDatabaseHas('login_activities', ['user_id' => $this->admin->id, 'area' => 'admin', 'status' => 'success', 'account' => 'admin']);
        $this->assertNotNull($this->admin->fresh()->last_login_at);

        $this->get('/login-activity')->assertOk()->assertSee('Chi Customer')->assertSee('Admin · Super Admin')->assertSee('Wrong password');
        $this->get('/login-activity?area=admin')->assertOk()->assertDontSee('chi@test.com');
    }

    public function test_customers_sign_up_and_sign_in_with_google_but_staff_cannot(): void
    {
        Setting::putMany(['google_client_id' => 'cid', 'google_client_secret' => 'secret', 'google_login_enabled' => '1']);
        // Stand-in for Google's servers (the route keeps one controller instance, so share a mutable holder).
        $google = new \stdClass();
        $google->profile = ['sub' => 'g-123', 'email' => 'new@gmail.com', 'email_verified' => true, 'name' => 'New Shopper'];
        $this->app->bind(GoogleController::class, function () use ($google) {
            return new class($google) extends GoogleController {
                public function __construct(private \stdClass $google) {}
                protected function fetchProfile(string $code): array { return $this->google->profile; }
            };
        });

        // Sign-up
        $this->get('/auth/google')->assertRedirect();
        $state = session('google_oauth_state');
        $this->get('/auth/google/callback?code=abc&state=' . $state)->assertRedirect(route('account'));
        $new = User::where('email', 'new@gmail.com')->first();
        $this->assertNotNull($new);
        $this->assertSame('g-123', $new->google_id);
        $this->assertAuthenticatedAs($new, 'web');
        $this->assertGuest('admin');
        $this->assertDatabaseHas('login_activities', ['user_id' => $new->id, 'method' => 'google', 'status' => 'success']);
        $this->post('/logout')->assertRedirect(route('home'));
        $this->assertGuest('web');

        // A staff member's Google account must never open the admin (or the shop).
        $google->profile = ['sub' => 'g-999', 'email' => 'admin@test.com', 'email_verified' => true, 'name' => 'Ada'];
        $this->get('/auth/google');
        $this->get('/auth/google/callback?code=abc&state=' . session('google_oauth_state'))
            ->assertRedirect(route('login'))->assertSessionHasErrors('email');
        $this->assertGuest('web');
        $this->assertGuest('admin');
        $this->assertNull($this->admin->fresh()->google_id);
    }

    public function test_password_reset_signs_staff_into_the_admin(): void
    {
        $token = \Illuminate\Support\Facades\Password::broker()->createToken($this->admin);
        $this->post('/password/reset', ['token' => $token, 'email' => 'admin@test.com', 'password' => 'newpass123', 'password_confirmation' => 'newpass123'])
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($this->admin, 'admin');
        $this->assertGuest('web');
    }

    // ------------------------------------------------------------------ currency

    private function enableUsd(): void
    {
        Setting::putMany([
            'enabled_currencies' => json_encode(['USD']),
            'currency_rates'     => json_encode(['USD' => 1550]),
            'stripe_enabled'     => '1',
            'stripe_secret_key'  => 'sk_test_x',
        ]);
    }

    public function test_admin_sets_up_extra_currencies(): void
    {
        $this->actingAs($this->admin, 'admin');
        $this->get('/settings')->assertOk()->assertSee('Other currencies shoppers can pay in');

        $base = ['store_name' => 'Lola', 'currency' => 'NGN', 'shipping_fee' => 1500, 'free_shipping_threshold' => 0, 'tax_rate' => 0];
        $this->put('/settings', $base + ['enabled_currencies' => ['USD', 'GBP'], 'currency_rates' => ['USD' => 1550, 'GBP' => ''], 'currency_markup' => 2])
            ->assertSessionHas('warning'); // GBP had no rate
        $this->assertSame(['NGN', 'USD'], Store::enabledCurrencies());
        $this->assertEquals(2, Store::currencyMarkup());

        // Changing the base currency switches the extra currencies off (their rates were against NGN).
        $this->put('/settings', array_merge($base, ['currency' => 'USD']) + ['enabled_currencies' => ['GBP'], 'currency_rates' => ['GBP' => 0.8]])
            ->assertSessionHas('warning');
        $this->assertSame(['USD'], Store::enabledCurrencies());
    }

    public function test_shopper_pays_in_their_chosen_currency_and_reports_stay_in_naira(): void
    {
        $this->enableUsd();
        $this->actingAs($this->customer);

        $this->get('/shop')->assertOk()->assertSee('₦31,000.00');
        $this->post('/currency', ['currency' => 'USD'])->assertRedirect();
        $this->get('/shop')->assertOk()->assertSee('$20.00')->assertDontSee('₦31,000.00');
        $this->post('/currency', ['currency' => 'XYZ']); // unknown → ignored
        $this->assertSame('USD', session('currency'));

        $this->postJson('/cart', ['product_id' => $this->product->id, 'quantity' => 2])->assertOk();
        // 2 × 31,000 + 1,500 delivery = 63,500 NGN = $40.97
        $this->get('/checkout')->assertOk()->assertSee('$40.97')->assertSee("You'll pay in USD", false)
            ->assertSee('Pay with card (Stripe)');

        // A page rendered in NGN can't place a USD order by surprise.
        $this->post('/checkout', $this->checkoutForm(['currency' => 'NGN', 'payment_method' => 'cod']))
            ->assertRedirect(route('checkout'))->assertSessionHas('warning');

        $this->post('/checkout', $this->checkoutForm(['currency' => 'USD', 'payment_method' => 'cod']))->assertRedirect();
        $order = Order::latest('id')->first();
        $this->assertSame('USD', $order->currency);
        $this->assertSame('NGN', $order->base_currency);
        $this->assertEquals(63500, (float) $order->total);       // base, for reports
        $this->assertEquals(40.97, $order->chargeAmount());       // what the shopper pays
        $this->assertEquals(1550, $order->exchange_rate);

        $this->get(route('order.success', $order))->assertOk()->assertSee('$40.97');
        $this->get(route('account.orders.show', $order))->assertOk()->assertSee('$40.97')->assertDontSee('₦63,500');

        // Admin always works in the base currency, with the charged amount alongside.
        $this->actingAs($this->admin, 'admin');
        $this->get(route('orders.show', $order))->assertOk()->assertSee('₦63,500.00')->assertSee('Customer paid in USD')->assertSee('$40.97');
        $this->get('/orders')->assertOk()->assertSee('₦63,500.00');
        $this->get('/dashboard')->assertOk();

        // The rate is frozen on the order — changing it later doesn't change what was charged.
        Setting::put('currency_rates', json_encode(['USD' => 1000]));
        $this->assertEquals(40.97, $order->fresh()->chargeAmount());
    }

    public function test_paystack_is_hidden_for_currencies_it_cannot_charge(): void
    {
        Setting::putMany([
            'enabled_currencies' => json_encode(['GBP']), 'currency_rates' => json_encode(['GBP' => 2000]),
            'paystack_enabled' => '1', 'paystack_secret_key' => 'sk_test_x', 'cod_enabled' => '0',
        ]);
        $this->actingAs($this->customer);
        app(CartService::class)->add($this->product, 1);

        $this->get('/checkout')->assertOk()->assertSee('Pay with Paystack');
        $this->post('/currency', ['currency' => 'GBP']);
        $this->get('/checkout')->assertOk()->assertDontSee('Pay with Paystack')->assertSee('Pay in NGN instead');
    }

    public function test_gateway_is_asked_for_the_charged_amount_and_currency(): void
    {
        $this->enableUsd();
        $this->actingAs($this->customer);
        $this->post('/currency', ['currency' => 'USD']);
        app(CartService::class)->add($this->product, 1);
        $order = app(OrderService::class)->placeFromCart($this->customer, [
            'name' => 'Chi', 'email' => 'chi@test.com', 'phone' => '1', 'address' => 'a', 'city' => 'b', 'state' => 'c',
        ], 'stripe');

        $this->assertSame('USD', $order->charge_currency);
        $this->assertSame(2097, \App\Services\PaymentGateway::minorUnits($order->chargeAmount(), $order->charge_currency)); // (31,000 + 1,500) / 1,550 = $20.97
    }

    private function checkoutForm(array $extra = []): array
    {
        return $extra + ['name' => 'Chi', 'email' => 'chi@test.com', 'phone' => '0803', 'address' => '1 Rd', 'city' => 'Ikeja', 'state' => 'Lagos'];
    }

    // ------------------------------------------------------------------ uploads

    public function test_product_photos_are_saved_where_the_site_serves_them_and_resized(): void
    {
        Storage::fake('public');
        $this->actingAs($this->admin, 'admin');

        $this->post(route('product.store'), [
            'product_name' => 'Pearl Drop', 'status' => 'published', 'category' => [Category::first()->id], 'sku' => 'PD-1',
            'stock' => 4, 'stock_alert' => 1, 'price' => 5000,
            'thumbnail' => UploadedFile::fake()->image('Big Phone Photo.jpg', 4000, 3000),
            'images'    => [UploadedFile::fake()->image('g1.png', 800, 800), UploadedFile::fake()->image('g2.webp', 500, 500)],
        ])->assertSessionHasNoErrors();

        $p = Product::where('sku', 'PD-1')->first();
        $relative = preg_replace('#^storage/#', '', $p->thumbnail);
        Storage::disk('public')->assertExists($relative);
        $this->assertStringNotContainsString(' ', $relative);
        [$w, $h] = getimagesizefromstring(Storage::disk('public')->get($relative));
        $this->assertSame(1600, $w);
        $this->assertSame(1200, $h);
        $this->assertSame(2, $p->images()->count());
        $this->assertStringContainsString('/storage/uploads/', $p->image_url);

        // Not an image / iPhone HEIC → clear message
        $this->post(route('product.store'), [
            'product_name' => 'Bad', 'status' => 'published', 'category' => [Category::first()->id], 'sku' => 'BAD-1',
            'stock' => 1, 'price' => 5, 'thumbnail' => UploadedFile::fake()->create('IMG_0001.heic', 500, 'image/heic'),
        ])->assertSessionHasErrors(['thumbnail']);
        $this->assertStringContainsString('HEIC', session('errors')->first('thumbnail'));
    }

    public function test_profile_photo_and_category_cover_uploads(): void
    {
        Storage::fake('public');
        $this->actingAs($this->admin, 'admin');

        $this->post(route('profile.update-avatar'), ['avatar' => UploadedFile::fake()->image('me.jpg', 2000, 2000), 'id' => $this->admin->id])
            ->assertOk()->assertJson(['success' => true]);
        $avatar = $this->admin->fresh()->avatar;
        Storage::disk('public')->assertExists($avatar);
        $this->assertStringContainsString('/storage/avatars/', $this->admin->fresh()->avatar_url);

        $this->postJson(route('profile.update-avatar'), ['avatar' => UploadedFile::fake()->create('doc.pdf', 10, 'application/pdf'), 'id' => $this->admin->id])
            ->assertStatus(422);

        $this->post(route('category.store'), ['name' => 'Anklets', 'status' => 'published', 'avatar' => UploadedFile::fake()->image('c.png', 300, 300)])
            ->assertSessionHas('success');
        $cat = Category::where('name', 'Anklets')->first();
        Storage::disk('public')->assertExists(preg_replace('#^storage/#', '', $cat->cover->path));
        $this->assertStringContainsString('/storage/uploads/', $cat->image_url);
    }

    public function test_images_saved_in_the_old_location_are_still_served(): void
    {
        Storage::fake('public');
        Storage::fake('legacy_public');
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=');
        Storage::disk('legacy_public')->put('uploads/old.png', $png);

        $this->get('/storage/uploads/old.png')->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->get('/storage/uploads/missing.png')->assertNotFound();
        $this->get('/storage/../.env')->assertNotFound();
    }
}
