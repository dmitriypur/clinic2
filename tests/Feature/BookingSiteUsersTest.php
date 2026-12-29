<?php

namespace Tests\Feature;

use App\Filament\Resources\SiteUserResource\Pages\ListSiteUsers;
use App\Http\Middleware\UtmParameters;
use App\Models\Staff;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class BookingSiteUsersTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        foreach (['create_users_table', 'add_uuid_and_phone_to_users_table', 'add_columns_to_users_table', 'create_staff_table', 'create_permission_tables'] as $migration) {
            (require glob(database_path("migrations/*_{$migration}.php"))[0])->up();
        }
    }

    private const DATA = [
        'phone' => '79999999999', 'full_name' => 'Иванов Иван Иванович',
        'city_id' => 1, 'appointment_datetime' => '2030-01-01 12:00',
        'utm_source' => 'yandex', 'source' => 'site', 'type' => 'Онлайн-запись',
    ];

    public function test_widget_reuses_contact_without_replacing_patient_data(): void
    {
        config(['zrenie-clinic.booking_api_base_url' => 'https://booking.test/api/v1/']);
        Http::fake(['https://booking.test/api/v1/applications' => Http::response([], 201)]);
        $ids = ['ym_client_id' => '12345678901234567890', 'yclid' => '12345678901234567891'];
        $this->postJson('/api/booking/applications', self::DATA + $ids + ['site_user_id' => 999])->assertCreated();
        $user = User::sole();
        $this->assertSame('+79999999999', $user->getRawOriginal('phone'));
        $this->postJson('/api/booking/applications', ['full_name' => 'Иванова Анна'] + self::DATA)->assertCreated();
        $this->assertSame('Иван', User::sole()->name);
        Http::assertSent(fn ($r) => $r->data() == self::DATA + $ids + ['site_user_id' => $user->id]);
        Http::assertSent(fn ($r) => $r['full_name'] === 'Иванова Анна' && $r['site_user_id'] === $user->id && ! isset($r['yclid']));
    }

    public function test_bad_phone_is_rejected_and_slot_errors_are_preserved(): void
    {
        Http::fake(['*' => Http::response(['errors' => ['onec_slot_id' => ['Занято']]], 422)]);
        $this->postJson('/api/booking/applications', ['phone' => '123'] + self::DATA)->assertJsonValidationErrors('phone');
        $this->assertDatabaseCount('users', 0);
        $this->postJson('/api/booking/applications', self::DATA)->assertJsonValidationErrors('onec_slot_id');
    }

    public function test_widget_can_still_show_service_unavailable_dialog(): void
    {
        Http::fake(['*' => Http::response(['code' => 'booking_service_unavailable'], 503)]);
        $this->postJson('/api/booking/applications', self::DATA)
            ->assertStatus(503)->assertJsonPath('code', 'booking_service_unavailable');
    }

    public function test_slot_booking_can_omit_datetime(): void
    {
        Http::fake(['*' => Http::response([], 201)]);
        $this->postJson('/api/booking/applications', [
            'appointment_datetime' => null, 'onec_slot_id' => 'slot-id',
        ] + self::DATA)->assertCreated();
    }

    public function test_click_id_survives_navigation_without_changing_utm(): void
    {
        $middleware = app(UtmParameters::class);
        $request = Request::create('/?yclid=12345678901234567890&utm_source=test');
        $middleware->handle($request, fn () => response('ok'));
        $this->assertSame('12345678901234567890', $request->cookie('yclid'));
        $cookie = Cookie::queued('yclid');
        $this->assertSame('test', session('utm_source'));
        $next = Request::create('/booking', 'GET', [], ['yclid' => $cookie->getValue()]);
        $middleware->handle($next, fn () => response('ok'));
        $this->assertSame('12345678901234567890', $next->cookie('yclid'));
    }

    public function test_only_super_admin_can_search_contacts(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $staff = Staff::create(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'test']);
        $this->actingAs($staff, 'staff');
        Livewire::test(ListSiteUsers::class)->assertForbidden();
        $staff->assignRole(Role::findOrCreate('super_admin', 'staff'));
        $user = User::create(['phone' => '+79999999999', 'name' => 'Иван', 'last_name' => 'Иванов', 'password' => 'test']);
        Livewire::test(ListSiteUsers::class)->searchTable('Иванов Иван')->assertCanSeeTableRecords([$user])
            ->searchTable('999 999-99-99')->assertCanSeeTableRecords([$user])
            ->searchTable('8 (999) 999-99-99')->assertCanSeeTableRecords([$user])
            ->searchTable('123456')->assertCanNotSeeTableRecords([$user]);
    }
}
