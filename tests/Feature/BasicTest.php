<?php

use App\Models\Permission;
use App\Models\User;

// Basic = Auth + Admin panel, no theme package installed

beforeEach(function () {
    $this->freshSite();
});

it('sends guests to login when no theme is active', function () {
    $this->get('/')->assertRedirect(route('login'));
    $this->get('/about-us')->assertRedirect(route('login'));
    $this->get('/login')->assertOk();
    $this->get('/register')->assertNotFound(); // no user panel without a theme
    $this->get('/admin/dashboard')->assertRedirect(route('login'));
    $this->get('/user/dashboard')->assertRedirect(route('login'));
});

it('logs the admin in to the admin dashboard', function () {
    $this->post('/login', ['username' => 'admin@gmail.com', 'password' => '123456789'])
        ->assertRedirect(route('admin.dashboard'));
    $this->assertAuthenticated();
});

it('rejects a wrong password', function () {
    $this->post('/login', ['username' => 'admin@gmail.com', 'password' => 'wrong-pass']);
    $this->assertGuest();
});

it('opens every admin page', function (string $url) {
    $this->actingAs($this->admin())->get($url)->assertOk();
})->with([
    '/admin/dashboard', '/admin/posts', '/admin/posts/categories', '/admin/posts/tags', '/admin/posts/comments/all',
    '/admin/pages', '/admin/medies', '/admin/inquiries', '/admin/subscribes', '/admin/sliders', '/admin/galleries',
    '/admin/clients', '/admin/brands', '/admin/menus', '/admin/users/admin', '/admin/users/customer', '/admin/users/roles',
    '/admin/my-profile', '/admin/setting/general', '/admin/setting/mail', '/admin/setting/sms', '/admin/setting/social',
]);

it('has no package content or user panel without a theme', function () {
    $this->actingAs($this->admin());
    $this->get('/admin/content/tours')->assertNotFound();
    $this->get('/user/dashboard')->assertNotFound();
});

it('creates a post from the admin panel', function () {
    $this->actingAs($this->admin())->get('/admin/posts/create')->assertRedirectContains('/admin/posts/edit/');
});

it('limits an admin role to its permissions', function () {
    $role = new Permission();
    $role->name = 'Writer';
    $role->permission = ['posts' => ['list' => 'on', 'add' => 'on']];
    $role->status = 'active';
    $role->save();

    $writer = User::factory()->create(['admin' => true, 'customer' => false, 'permission_id' => $role->id, 'status' => 1]);

    $this->actingAs($writer);
    $this->get('/admin/posts')->assertOk();
    $this->get('/admin/pages')->assertForbidden();
    $this->get('/admin/users/roles')->assertForbidden();
    expect($writer->can('posts.publish'))->toBeFalse();
});

it('keeps customers out of the admin panel', function () {
    $customer = User::factory()->create(['admin' => false, 'customer' => true, 'status' => 1]);
    $response = $this->actingAs($customer)->get('/admin/dashboard');
    expect($response->status())->not->toBe(200);
});

it('shows no sign up link and no placeholder logo without a theme', function () {
    general()->fill(['register_status' => true])->save();
    $this->get('/login')->assertOk()
        ->assertDontSee('Sign Up for free')
        ->assertDontSee('no-logo.png')
        ->assertDontSee('class="auth-logo"', false);
});

it('shows the uploaded logo on the login card', function () {
    general()->fill(['logo' => 'medies/my-logo.png'])->save();
    $this->get('/login')->assertOk()->assertSee('class="auth-logo"', false)->assertSee('medies/my-logo.png');
});

it('offers only the default page template without a theme', function () {
    $this->actingAs($this->admin());
    $edit = $this->get('/admin/pages/create')->headers->get('Location');
    $this->get($edit)->assertOk()
        ->assertSee('Default Template')
        ->assertDontSee('value="About Us"', false)
        ->assertDontSee('value="Latest Blog"', false)
        ->assertDontSee('value="All Brands"', false);
});
