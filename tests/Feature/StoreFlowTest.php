<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use App\Services\CartService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use App\Models\Permission;
use App\Models\Role;
use Tests\TestCase;

class StoreFlowTest extends TestCase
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
        $this->customer = User::create(['name' => 'Chi Customer', 'email' => 'chi@test.com', 'password' => Hash::make('secret123')]);

        $cat = Category::create(['name' => 'Rings', 'status' => 'published', 'description' => 'x']);
        $this->product = Product::create([
            'name' => 'Gold Ring', 'sku' => 'GR-1', 'status' => 'Published', 'stock' => 5, 'stock_alert' => 2,
            'base_price' => 10000, 'sale_price' => 8000, 'on_sale' => true, 'cost_price' => 5000,
        ]);
        $this->product->categories()->attach($cat->id);
        Setting::putMany(['currency' => 'NGN', 'shipping_fee' => 1500, 'free_shipping_threshold' => 50000, 'cod_enabled' => '1']);
    }

    public function test_guests_are_sent_to_the_right_login(): void
    {
        $this->get('/account')->assertRedirect('/login');
        $this->get('/checkout')->assertRedirect('/login');
        $this->get('/dashboard')->assertRedirect('/admin/login');
        $this->get('/orders')->assertRedirect('/admin/login');
        $this->get('/login')->assertOk()->assertSee('Welcome back');
        $this->get('/admin/login')->assertOk()->assertSee('Admin sign in');
        $this->get('/userlogin')->assertRedirect('/login');
    }

    public function test_customer_cannot_use_admin_login_or_admin_pages(): void
    {
        $this->post('/admin/login', ['email' => 'chi@test.com', 'password' => 'secret123'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->actingAs($this->customer)->get('/dashboard')->assertRedirect('/admin/login');
    }

    public function test_login_redirects_by_role(): void
    {
        $this->post('/login', ['email' => 'chi@test.com', 'password' => 'secret123'])->assertRedirect(route('account'));
        $this->post('/logout');
        $this->post('/admin/login', ['email' => 'admin@test.com', 'password' => 'secret123'])->assertRedirect(route('dashboard'));
    }

    public function test_register_and_password_reset(): void
    {
        Notification::fake();
        $this->post('/register', [
            'name' => 'New Person', 'email' => 'new@test.com', 'password' => 'abc12345', 'password_confirmation' => 'abc12345', 'terms' => 1,
        ])->assertRedirect(route('account'));
        $this->assertAuthenticated();
        $this->post('/logout');

        $this->post('/password/email', ['email' => 'new@test.com'])->assertSessionHas('status');
        Notification::assertSentTo(User::where('email', 'new@test.com')->first(), \App\Notifications\ResetPasswordNotification::class);
        $this->post('/password/email', ['email' => 'nobody@test.com'])->assertSessionHas('status');
    }

    public function test_guest_cart_merges_on_login_and_checkout_reserves_stock(): void
    {
        $this->postJson('/cart', ['product_id' => $this->product->id, 'quantity' => 2])
            ->assertOk()->assertJson(['success' => true, 'cart_count' => 2]);
        $this->postJson('/cart', ['product_id' => $this->product->id, 'quantity' => 10])->assertStatus(422);
        $this->get('/cart')->assertOk()->assertSee('Gold Ring');

        $this->post('/login', ['email' => 'chi@test.com', 'password' => 'secret123']);
        $this->assertSame(2, $this->customer->cartItems()->first()->quantity);

        $this->get('/checkout')->assertOk()->assertSee('Pay on delivery');
        $res = $this->post('/checkout', [
            'name' => 'Chi', 'email' => 'chi@test.com', 'phone' => '0800', 'address' => '1 Road', 'city' => 'Lagos', 'state' => 'Lagos',
            'payment_method' => 'cod',
        ]);
        $order = Order::first();
        $res->assertRedirect(route('order.success', $order));
        $this->assertEquals(16000, (float) $order->subtotal);
        $this->assertEquals(1500, (float) $order->shipping);
        $this->assertEquals(17500, (float) $order->total);
        $this->assertSame(3, $this->product->fresh()->stock);
        $this->assertSame(0, $this->customer->cartItems()->count());
        $this->get(route('order.success', $order))->assertOk()->assertSee($order->order_number);

        // Customer cancels → stock returns
        $this->post(route('account.orders.cancel', $order))->assertSessionHas('success');
        $this->assertSame(5, $this->product->fresh()->stock);
    }

    public function test_admin_marks_payment_and_reports_are_accurate(): void
    {
        $this->actingAs($this->customer);
        app(CartService::class)->add($this->product, 1);
        $order = app(\App\Services\OrderService::class)->placeFromCart($this->customer, [
            'name' => 'Chi', 'email' => 'chi@test.com', 'phone' => '0800', 'address' => 'a', 'city' => 'b', 'state' => 'c',
        ], 'bank_transfer');

        $this->actingAs($this->admin, 'admin');
        $this->patch(route('orders.payment', $order), ['payment_status' => 'paid', 'reference' => 'BANK-1'])->assertSessionHas('success');
        $order->refresh();
        $this->assertTrue($order->isPaid());
        $this->assertSame('processing', $order->status);

        $this->get('/dashboard')->assertOk()->assertSee(money(9500));
        $this->get('/sales')->assertOk()->assertSee('Gold Ring');
        $this->get('/transactions')->assertOk()->assertSee('BANK-1');
        $this->get('/orders')->assertOk()->assertSee($order->order_number);
        $this->get(route('orders.show', $order))->assertOk();
        $this->get(route('orders.invoice', $order))->assertOk();
        $this->get('/shop-customers')->assertOk()->assertSee('Chi Customer');
        $this->get('/settings')->assertOk();

        $this->patch(route('orders.status', $order), ['status' => 'refunded'])->assertSessionHas('success');
        $this->assertSame(5, $this->product->fresh()->stock);
        $this->assertSame('refunded', $order->fresh()->payment_status);
    }

    public function test_admin_pages_render(): void
    {
        $this->actingAs($this->admin, 'admin');
        foreach (['/product', '/product/create', '/category', '/brand', '/tag', '/unit', '/variant', '/store', '/users', '/roles', '/roles/1', '/adduser/1', '/permissions', '/overview/1', '/users/1', '/user/settings/1', '/users/staff/template?rows=5&role=Super+Admin', '/pos', '/stocks', '/orders/export', '/sales/export', '/transactions/export'] as $url) {
            $r = $this->get($url); $this->assertSame(200, $r->getStatusCode(), $url . " => " . $r->getStatusCode() . " " . substr(strip_tags((string) (isset($r->baseResponse->exception) ? $r->baseResponse->exception->getMessage() : "")), 0, 300));
        }
    }

    public function test_pos_sale_is_paid_and_reduces_stock(): void
    {
        $this->actingAs($this->admin, 'admin')->postJson('/pos', [
            'items' => [['product_id' => $this->product->id, 'quantity' => 2]], 'channel' => 'cash', 'discount' => 1000,
        ])->assertOk()->assertJson(['success' => true]);
        $order = Order::first();
        $this->assertSame('paid', $order->payment_status);
        $this->assertEquals(15000, (float) $order->total);
        $this->assertSame(3, $this->product->fresh()->stock);
        $this->postJson('/pos', ['items' => [['product_id' => $this->product->id, 'quantity' => 9]], 'channel' => 'card'])->assertStatus(422);
    }

    public function test_paystack_callback_marks_order_paid_once(): void
    {
        Setting::putMany(['paystack_enabled' => '1', 'paystack_secret_key' => 'sk_test_x']);
        $this->actingAs($this->customer);
        app(CartService::class)->add($this->product, 1);
        $order = app(\App\Services\OrderService::class)->placeFromCart($this->customer, [
            'name' => 'Chi', 'email' => 'chi@test.com', 'phone' => '1', 'address' => 'a', 'city' => 'b', 'state' => 'c',
        ], 'paystack');
        \App\Models\Payment::create(['order_id' => $order->id, 'user_id' => $this->customer->id, 'payment_method' => 'paystack', 'reference' => 'REF1', 'amount' => $order->total, 'currency' => 'NGN', 'status' => 'pending']);

        $gw = \Mockery::mock(\App\Services\PaymentGateway::class);
        $gw->shouldReceive('paystackVerify')->andReturn(['method' => 'paystack', 'reference' => 'REF1', 'transaction_id' => '99', 'amount' => (float) $order->total, 'currency' => 'NGN', 'channel' => 'card', 'raw' => []]);
        $this->app->instance(\App\Services\PaymentGateway::class, $gw);

        $this->get('/payment/paystack/callback?reference=REF1')->assertRedirect(route('order.success', $order));
        $this->get('/payment/paystack/callback?reference=REF1');
        $order->refresh();
        $this->assertTrue($order->isPaid());
        $this->assertSame(1, \App\Models\Payment::where('order_id', $order->id)->count());
        $this->assertSame(1, \App\Models\Payment::where('status', 'success')->count());

        // Webhook with a bad signature is rejected
        $this->postJson('/webhooks/paystack', ['event' => 'charge.success'], ['x-paystack-signature' => 'nope'])->assertStatus(401);
        $body = json_encode(['event' => 'charge.success', 'data' => ['reference' => 'REF1']]);
        $this->call('POST', '/webhooks/paystack', [], [], [], ['HTTP_X_PAYSTACK_SIGNATURE' => hash_hmac('sha512', $body, 'sk_test_x'), 'CONTENT_TYPE' => 'application/json'], $body)->assertOk();
    }

    public function test_failed_paystack_callback_keeps_order_unpaid(): void
    {
        $this->actingAs($this->customer);
        app(CartService::class)->add($this->product, 1);
        $order = app(\App\Services\OrderService::class)->placeFromCart($this->customer, [
            'name' => 'Chi', 'email' => 'chi@test.com', 'phone' => '1', 'address' => 'a', 'city' => 'b', 'state' => 'c',
        ], 'paystack');
        \App\Models\Payment::create(['order_id' => $order->id, 'payment_method' => 'paystack', 'reference' => 'REF2', 'amount' => $order->total, 'currency' => 'NGN', 'status' => 'pending']);
        $gw = \Mockery::mock(\App\Services\PaymentGateway::class);
        $gw->shouldReceive('paystackVerify')->andReturn(null);
        $this->app->instance(\App\Services\PaymentGateway::class, $gw);

        $this->get('/payment/paystack/callback?reference=REF2')->assertRedirect(route('account.orders.show', $order));
        $this->assertSame('failed', $order->fresh()->payment_status);
        $this->get(route('account.orders.show', $order))->assertOk()->assertSee('Pay now');
    }

    public function test_admin_can_create_and_edit_products_and_categories(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');
        $this->actingAs($this->admin, 'admin');
        $cat = Category::first();

        $this->post(route('category.store'), ['name' => 'Earrings', 'status' => 'published', 'is_featured' => 1, 'avatar' => \Illuminate\Http\UploadedFile::fake()->image('c.jpg')])
            ->assertSessionHas('success');
        $this->assertSame('earrings', Category::where('name', 'Earrings')->value('slug'));

        $this->post(route('product.store'), [
            'product_name' => 'Pearl Drop', 'status' => 'published', 'category' => [$cat->id], 'sku' => 'PD-1',
            'stock' => 4, 'stock_alert' => 1, 'price' => 5000, 'sale_price' => 4500,
            'thumbnail' => \Illuminate\Http\UploadedFile::fake()->image('p.jpg'),
            'images' => [\Illuminate\Http\UploadedFile::fake()->image('g1.jpg')],
        ])->assertSessionHasNoErrors()->assertRedirect();
        $p = Product::where('sku', 'PD-1')->first();
        $this->assertEquals(4500, $p->price);
        $this->assertSame(1, $p->images()->count());
        $this->get(route('product.edit', $p))->assertOk()->assertSee('Pearl Drop');

        $this->put(route('product.update', $p), [
            'product_name' => 'Pearl Drop', 'status' => 'published', 'category' => [$cat->id], 'sku' => 'PD-1',
            'stock' => 10, 'price' => 5000, 'remove_images' => [$p->images()->first()->id],
        ])->assertSessionHasNoErrors();
        $this->assertSame(10, $p->fresh()->stock);
        $this->assertSame(0, $p->images()->count());
        $this->assertDatabaseHas('stocks', ['product_id' => $p->id, 'quantity' => 6]);

        $this->post(route('tag.store'), ['name' => 'Bridal'])->assertSessionHas('success');
        $this->deleteJson(route('tag.destroy', \App\Models\Tag::first()))->assertJson(['success' => true]);
        $this->get('/product?stock=low&q=Pearl')->assertOk();
    }

    public function test_wishlist_review_and_account_pages(): void
    {
        $this->actingAs($this->customer);
        $this->postJson('/wishlist', ['product_id' => $this->product->id, 'toggle' => true])->assertJson(['saved' => true, 'count' => 1]);
        $this->get('/wishlist')->assertOk()->assertSee('Gold Ring');
        $this->get('/shop/show/' . $this->product->id)->assertOk()->assertSee('ri-heart-3-fill', false);
        $this->postJson('/wishlist', ['product_id' => $this->product->id, 'toggle' => true])->assertJson(['saved' => false, 'count' => 0]);

        $this->post(route('reviews.store', $this->product->id), ['rating' => 5, 'comment' => 'Lovely'])->assertRedirect();
        $this->post(route('reviews.store', $this->product->id), ['rating' => 4, 'comment' => 'Still lovely']);
        $this->assertSame(1, \App\Models\Review::count());
        $this->get('/shop/show/' . $this->product->id)->assertSee('Still lovely');

        $this->put(route('account.profile'), ['name' => 'Chi C', 'email' => 'chi@test.com', 'phone' => '0803'])->assertSessionHas('success');
        $this->put(route('account.password'), ['current_password' => 'wrong', 'password' => 'newpass123', 'password_confirmation' => 'newpass123'])->assertSessionHasErrorsIn('password');
        $this->post(route('user.address.update'), ['street' => '2 Rd', 'city' => 'Ikeja', 'state' => 'Lagos'])->assertRedirect();
        $this->get('/account')->assertOk()->assertSee('Ikeja', false);
        $this->get('/shop?category=rings&sort=price_asc&min=1000&max=9000&in_stock=1')->assertOk()->assertSee('Gold Ring');
        $this->getJson('/products/search?q=gold')->assertJsonPath('results.0.name', 'Gold Ring');
    }

    public function test_product_delete_archives_when_ordered_and_removes_otherwise(): void
    {
        $this->actingAs($this->admin, 'admin');
        $fresh = Product::create(['name' => 'Never Sold', 'sku' => 'NS-1', 'status' => 'published', 'stock' => 2, 'stock_alert' => 1, 'base_price' => 100]);
        $this->deleteJson(route('product.destroy', $fresh))->assertJson(['success' => true, 'archived' => false]);
        $this->assertNull(Product::withTrashed()->find($fresh->id));

        $this->actingAs($this->customer);
        app(CartService::class)->add($this->product, 1);
        $order = app(\App\Services\OrderService::class)->placeFromCart($this->customer, ['name' => 'C', 'email' => 'c@t.com', 'phone' => '1', 'address' => 'a', 'city' => 'b', 'state' => 'c'], 'cod');
        $this->postJson('/wishlist', ['product_id' => $this->product->id]);

        $this->actingAs($this->admin, 'admin');
        $this->deleteJson(route('product.destroy', $this->product))->assertJson(['success' => true, 'archived' => true]);
        $this->assertSoftDeleted('products', ['id' => $this->product->id]);
        $this->assertSame(0, \App\Models\WishlistItem::count());
        $this->get('/product')->assertOk()->assertDontSee('Gold Ring');
        $this->get('/product?status=archived')->assertOk()->assertSee('Gold Ring')->assertSee('Restore');
        $this->get(route('orders.show', $order))->assertOk()->assertSee('Gold Ring');
        $this->get(route('product.edit', $this->product->id))->assertOk()->assertSee('This product is archived');
        $this->get('/sales')->assertOk();
        $this->get('/shop/show/' . $this->product->id)->assertNotFound();

        $this->patch(route('product.restore', $this->product->id))->assertRedirect(route('product.edit', $this->product->id));
        $this->assertNotSoftDeleted('products', ['id' => $this->product->id]);
    }

    public function test_roles_limit_what_staff_can_do(): void
    {
        $this->artisan('migrate'); // runs the permission migration in the test DB
        $assistant = User::create(['name' => 'Sam Sales', 'email' => 'sam@test.com', 'password' => Hash::make('secret123')]);
        $assistant->assignRole('Sales Assistant');

        $this->actingAs($assistant, 'admin');
        $this->get('/dashboard')->assertOk()->assertDontSee('Store settings');
        $this->get('/orders')->assertOk();
        $this->get('/pos')->assertOk();
        $this->get('/product')->assertOk();
        $this->get('/settings')->assertForbidden()->assertSee('have access');
        $this->get('/users')->assertForbidden();
        $this->get('/category')->assertForbidden();
        $this->get('/product/create')->assertForbidden();
        $this->deleteJson(route('product.destroy', $this->product))->assertForbidden();
        $this->get('/overview/' . $assistant->id)->assertOk();
        $this->get('/user/settings/' . $assistant->id)->assertOk();
        $this->get('/user/settings/' . $this->admin->id)->assertForbidden();
        $this->post('/profile/update-info', ['id' => $assistant->id, 'fname' => 'Sam', 'lname' => 'S'])->assertSessionHas('success');
        $this->assertSame('Sam S', $assistant->fresh()->name);
        $this->postJson('/profile/update-password', ['userid' => $assistant->id, 'current_password' => 'wrong', 'password' => 'newpass123', 'password_confirmation' => 'newpass123'])->assertStatus(422);
        $this->postJson('/profile/update-password', ['userid' => $assistant->id, 'current_password' => 'secret123', 'password' => 'newpass123', 'password_confirmation' => 'newpass123'])->assertOk()->assertJson(['success' => true]);
        $this->assertTrue(Hash::check('newpass123', $assistant->fresh()->password));
        $this->postJson('/profile/update-email', ['userid' => $assistant->id, 'emailaddress' => 'sam2@test.com', 'emailaddress_confirmation' => 'sam2@test.com'])->assertOk();
        $this->assertSame('sam2@test.com', $assistant->fresh()->email);

        // An Admin (not Super Admin) can manage staff but cannot create or change Super Admins
        $boss = User::create(['name' => 'Ade Admin', 'email' => 'ade@test.com', 'password' => Hash::make('secret123')]);
        Role::firstOrCreate(['name' => 'Admin'])->syncPermissions(Permission::all());
        $boss->assignRole('Admin');
        $this->actingAs($boss, 'admin');
        $this->postJson('/users', ['name' => 'X', 'email' => 'x@test.com', 'password' => 'abc12345', 'password_confirmation' => 'abc12345', 'roles' => ['Super Admin']])->assertStatus(403);
        $this->assertDatabaseMissing('users', ['email' => 'x@test.com']);
        $this->putJson('/users/' . $this->admin->id, ['name' => 'Hacked', 'email' => 'admin@test.com', 'roles' => ['Admin']])->assertStatus(403);
        $this->assertSame('Ada Admin', $this->admin->fresh()->name);
        $this->deleteJson('/users/' . $this->admin->id)->assertStatus(403);
        $this->postJson('/users', ['name' => 'New Staff', 'email' => 'ns@test.com', 'password' => 'abc12345', 'password_confirmation' => 'abc12345', 'roles' => ['Sales Assistant']])
            ->assertCreated()->assertJsonPath('user.email', 'ns@test.com');
        $ns = User::where('email', 'ns@test.com')->first();
        $this->assertTrue($ns->hasRole('Sales Assistant'));
        $this->assertTrue($ns->isStaff());
        $this->putJson('/users/' . $ns->id, ['name' => 'New Staff', 'email' => 'ns@test.com', 'roles' => ['Store Manager'], 'is_active' => 0])->assertOk();
        $this->assertTrue($ns->fresh()->hasRole('Store Manager'));
        $this->assertFalse((bool) $ns->fresh()->is_active);
        $this->get('/users')->assertOk()->assertSee('New Staff');
        $this->deleteJson('/users/' . $boss->id)->assertStatus(422); // not yourself
        $this->deleteJson('/users/' . $ns->id)->assertOk();
        $this->assertDatabaseMissing('users', ['email' => 'ns@test.com']);

        // Role membership: add, remove, bulk remove; Super Admin role is protected
        $manager = Role::findByName('Store Manager');
        $this->get('/roles/' . $manager->id)->assertOk()->assertSee('Store Manager');
        $this->post('/updateuserrole', ['roleid' => $manager->id, 'users' => [$assistant->id, $this->customer->id]])->assertRedirect()->assertSessionHas('success');
        $this->assertTrue($assistant->fresh()->hasRole('Store Manager'));
        $this->assertTrue($this->customer->fresh()->isStaff()); // shopper given a staff role becomes staff
        $this->deleteJson(route('roles.removeuserrole', [$assistant->id, $manager->id]))->assertOk()->assertJson(['success' => true]);
        $this->assertFalse($assistant->fresh()->hasRole('Store Manager'));
        $this->postJson('/roles/bulk-remove-users', ['role_id' => $manager->id, 'selected_users' => [$this->customer->id]])->assertOk()->assertJson(['removed_count' => 1]);
        $this->getJson('/roles/' . $manager->id . '/users')->assertOk()->assertJson(['success' => true, 'total' => 0]);
        $super = Role::findByName('Super Admin');
        $this->post('/updateuserrole', ['roleid' => $super->id, 'users' => [$assistant->id]])->assertSessionHas('error');
        $this->assertFalse($assistant->fresh()->hasRole('Super Admin'));
        $this->deleteJson(route('roles.removeuserrole', [$this->admin->id, $super->id]))->assertStatus(403);
        $this->deleteJson('/roles/' . $super->id)->assertStatus(422);
    }

    public function test_super_admin_manages_roles_and_imports_staff(): void
    {
        $this->artisan('migrate');
        $this->actingAs($this->admin, 'admin');
        $perms = Permission::whereIn('name', ['View orders', 'Use point of sale'])->pluck('id')->all();
        $this->post('/roles', ['name' => 'Cashier', 'badge' => 'badge bg-warning', 'permission' => $perms])->assertRedirect();
        $cashier = Role::findByName('Cashier');
        $this->assertEqualsCanonicalizing(['View orders', 'Use point of sale'], $cashier->permissions->pluck('name')->all());
        $viewOrders = Permission::findByName('View orders')->id;
        $this->put('/roles/' . $cashier->id, ['name' => 'Till Operator', 'badge' => 'badge bg-info', 'permission' => [$viewOrders]])->assertRedirect();
        $this->assertSame(['View orders'], $cashier->fresh()->permissions->pluck('name')->all());
        $this->post('/roles', ['name' => 'Empty', 'permission' => []])->assertSessionHasErrors('permission');
        $this->get('/roles')->assertOk()->assertSee('Till Operator');
        $this->get('/permissions')->assertOk()->assertSee('Use point of sale');
        $this->deleteJson('/roles/' . $cashier->id)->assertOk();
        $this->assertDatabaseMissing('roles', ['name' => 'Till Operator']);

        // Staff import from a spreadsheet
        $csv = "Name,Email,Role,Password\nImported One,imp1@test.com,Sales Assistant,pass12345\nBad Role,imp2@test.com,Nope,pass12345\nShort Pw,imp3@test.com,Sales Assistant,abc\n";
        $file = \Illuminate\Http\UploadedFile::fake()->createWithContent('staff.csv', $csv);
        $this->post('/users/staff/import', ['filesheet' => $file], ['Accept' => 'application/json'])->assertOk()->assertJson(['success' => true, 'created_count' => 1]);
        $imp = User::where('email', 'imp1@test.com')->first();
        $this->assertNotNull($imp);
        $this->assertTrue($imp->hasRole('Sales Assistant'));
        $this->assertDatabaseMissing('users', ['email' => 'imp2@test.com']);
        $this->assertDatabaseMissing('users', ['email' => 'imp3@test.com']);
    }

    public function test_storefront_pages_render(): void
    {
        foreach (['/', '/shop', '/shop/show/' . $this->product->id, '/about', '/cart', '/register', '/password/reset'] as $url) {
            $r = $this->get($url); $this->assertSame(200, $r->getStatusCode(), $url . " => " . $r->getStatusCode() . " " . substr(strip_tags((string) (isset($r->baseResponse->exception) ? $r->baseResponse->exception->getMessage() : "")), 0, 300));
        }
        $this->actingAs($this->customer)->get('/account')->assertOk();
    }
}
