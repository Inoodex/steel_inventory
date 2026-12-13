<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\Vendor;
use App\Models\Lot;
use App\Models\Purchase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class LotPdfButtonsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Lot $lot;

    protected function setUp(): void
    {
        parent::setUp();

        $role = Role::firstOrCreate(['name' => 'Super Admin', 'guard_name' => 'web']);
        $this->admin = User::create([
            'name' => 'Lot Admin',
            'email' => 'lot.admin@steel.test',
            'password' => Hash::make('secret123'),
            'status' => '1',
        ]);
        $this->admin->assignRole($role);

        $warehouse = Warehouse::create([
            'name' => 'Central Yard',
            'code' => 'YARD-1',
            'type' => 'warehouse',
            'status' => 'active',
        ]);

        $vendor = Vendor::create([
            'name' => 'PDF Button Vendor',
            'phone' => '01711223344',
            'status' => 'active',
        ]);

        $this->lot = Lot::create([
            'lot_number' => 'LOT-PDF-BTN-1',
            'vendor_id' => $vendor->id,
            'lot_date' => now()->toDateString(),
            'status' => 'active',
        ]);

        Purchase::create([
            'lot_id' => $this->lot->id,
            'vendor_id' => $vendor->id,
            'warehouse_id' => $warehouse->id,
            'total_weight' => 1000,
            'unit_price' => 80,
            'total_price' => 80000,
            'payment' => 80000,
            'due' => 0,
        ]);
    }

    public function test_lot_show_page_has_export_pdf_button(): void
    {
        $response = $this->actingAs($this->admin)->get(route('lots.show', $this->lot->id));

        $response->assertStatus(200);
        $response->assertSee('Export PDF');
        $response->assertSee(route('lots.report.pdf', ['lot_id' => $this->lot->id]), false);
    }

    public function test_lots_index_has_export_pdf_buttons(): void
    {
        $response = $this->actingAs($this->admin)->get(route('lots.index'));

        $response->assertStatus(200);
        $response->assertSee('Export PDF');
        $response->assertSee(route('lots.report.pdf', ['lot_id' => $this->lot->id]), false);
        $response->assertSee(route('lots.report.pdf'), false);
    }

    public function test_individual_lot_pdf_downloads_as_pdf(): void
    {
        $response = $this->actingAs($this->admin)
            ->get(route('lots.report.pdf', ['lot_id' => $this->lot->id]));

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/pdf');
    }
}
