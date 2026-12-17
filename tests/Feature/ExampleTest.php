<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_guest_root_redirects_to_the_login_route(): void
    {
        $this->get('/')
            ->assertRedirect(route('admin.login'));
    }

    public function test_guest_can_open_the_login_page(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('sweetalert2.min.css')
            ->assertSee('assets/vendor/sweetalert2/sweetalert2.all.min.js')
            ->assertSee('assets/js/shared/sweet-alerts.js');
    }

    public function test_guest_login_page_renders_flash_messages_for_sweetalert(): void
    {
        $this->withSession(['success' => 'Account saved.'])
            ->get('/login')
            ->assertOk()
            ->assertSee('id="sweetAlertMessages"', false)
            ->assertSee('Account saved.');
    }

    public function test_guest_cannot_open_the_admin_dashboard(): void
    {
        $this->get('/dashboard')
            ->assertRedirect('/login');
    }

    public function test_guest_cannot_open_the_student_portal(): void
    {
        $this->get('/student/dashboard')
            ->assertRedirect('/login');
    }
}
