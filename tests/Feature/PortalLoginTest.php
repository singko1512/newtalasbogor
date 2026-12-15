<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PortalLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_portal_modal_renders_login_form_and_embeds_all_slogin_options(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('data-portal-login-form', false);
        $response->assertSee('data-portal-combobox', false);
        $response->assertSee('data-portal-combobox-trigger', false);
        $response->assertSee('data-portal-combobox-panel', false);
        $response->assertSee('data-portal-combobox-list', false);
        $response->assertSee('id="portal-login-instansi"', false);
        $response->assertSee('id="portal-login-password"', false);
        $response->assertSee('id="portal-login-captcha"', false);
        $response->assertSee('data-portal-captcha-img', false);
        $response->assertSee('data-portal-captcha-reload', false);
        $response->assertSee('id="talas-login-options-json"', false);
        $response->assertSee('--- PILIH SKPD ---');
        $response->assertSee('Pengajuan &amp; pelacakan e-tiket layanan SKPD (10 katalog layanan)', false);
        $response->assertSee('Pengajuan pendaftaran &amp; perpanjangan domain resmi *.desa.id', false);
        $response->assertSee('Data Website Instansi (query Kabupaten, Dinas, Kecamatan, Kelurahan, Desa, &amp; Lainnya)', false);
        $response->assertDontSee('Login Admin Resmi');
        $response->assertDontSee('Buka Portal Resmi TALAS');
        $response->assertDontSee('<strong class="font-bold text-[#10231b]">Rujukan:</strong>', false);

        $html = $response->getContent();
        $this->assertIsString($html);
        $this->assertSame(
            1,
            preg_match('/<script id="talas-login-options-json" type="application\/json">(.*?)<\/script>/s', $html, $matches)
        );

        /** @var array<string, array{field: string, placeholder: string, options: array<int, array{value: string, label: string}>}> $payload */
        $payload = json_decode(html_entity_decode($matches[1], ENT_QUOTES, 'UTF-8'), true, 512, JSON_THROW_ON_ERROR);

        $this->assertCount(38, $payload['skpd']['options']);
        $this->assertCount(40, $payload['kec']['options']);
        $this->assertCount(416, $payload['desa']['options']);
        $this->assertCount(3, $payload['admin']['options']);
        $this->assertSame('--- PILIH KECAMATAN ---', $payload['kec']['placeholder']);
        $this->assertSame('--- PILIH DESA ---', $payload['desa']['placeholder']);
        $this->assertSame('--- PILIH ---', $payload['admin']['placeholder']);
        $this->assertSame('ADMIN-APTIKA', $payload['admin']['options'][0]['value']);
        $this->assertSame('APLIKASI INFORMATIKA', $payload['admin']['options'][0]['label']);
    }

    public function test_portal_captcha_endpoint_returns_svg_and_stores_session_code(): void
    {
        $response = $this->get(route('portal.captcha'));

        $response->assertStatus(200);
        $this->assertStringStartsWith('image/svg+xml', (string) $response->headers->get('Content-Type'));
        $response->assertSee('<svg', false);

        $code = session('portal_captcha');
        $this->assertIsString($code);
        $this->assertMatchesRegularExpression('/^\d{4}$/', $code);
    }

    public function test_portal_login_rejects_unselected_instansi_and_invalid_captcha(): void
    {
        $this->get(route('portal.captcha'));

        $missingInstansiResponse = $this->from('/')->post(route('portal.login'), [
            'role' => 'skpd',
            'instansi' => '0',
            'password' => 'secret123',
            'captcha' => (string) session('portal_captcha'),
        ]);

        $missingInstansiResponse->assertRedirect('/');
        $missingInstansiResponse->assertSessionHasErrorsIn('portalLogin', ['instansi']);
        $missingInstansiResponse->assertSessionHas('portal_open', true);

        $this->get(route('portal.captcha'));
        $validCode = (string) session('portal_captcha');
        $wrongCode = $validCode === '0000' ? '9999' : '0000';

        $wrongCaptchaResponse = $this->from('/')->post(route('portal.login'), [
            'role' => 'skpd',
            'instansi' => 'DISKOMINFO',
            'password' => 'secret123',
            'captcha' => $wrongCode,
        ]);

        $wrongCaptchaResponse->assertRedirect('/');
        $wrongCaptchaResponse->assertSessionHasErrorsIn('portalLogin', ['captcha']);
        $wrongCaptchaResponse->assertSessionHas('portal_open', true);
        $this->assertNull(session('portal_captcha'));
    }

    public function test_portal_login_authenticates_valid_user_with_matching_captcha(): void
    {
        $user = User::factory()->create([
            'name' => 'DISKOMINFO',
            'password' => Hash::make('rahasia123'),
        ]);

        $this->get(route('portal.captcha'));
        $captchaCode = (string) session('portal_captcha');

        $response = $this->from('/')->post(route('portal.login'), [
            'role' => 'skpd',
            'instansi' => 'DISKOMINFO',
            'password' => 'rahasia123',
            'captcha' => $captchaCode,
        ]);

        $response->assertRedirect(route('pegawai.dashboard'));
        $this->assertAuthenticatedAs($user);
        $this->assertAuthenticatedAs($user, 'pegawai');
    }
}
