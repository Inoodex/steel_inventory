<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Customer;
use App\Models\Warehouse;
use App\Models\Vendor;
use App\Models\Lot;
use App\Models\Coil;
use App\Models\Sale;
use App\Models\SalesItem;
use App\Models\Payment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class SaleWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Customer $customer;
    private Warehouse $warehouse;
    private Vendor $vendor;
    private Lot $lot;
    private Coil $coil;

    protected function setUp(): void
    {
        parent::setUp();

        $role = Role::firstOrCreate(['name' => 'Super Admin', 'guard_name' => 'web']);
        $this->admin = User::create([
            'name' => 'Sales Officer',
            'email' => 'sales@steel.test',
            'password' => Hash::make('secret123'),
            'status' => '1',
        ]);
        $this->admin->assignRole($role);

        $this->customer = Customer::create([
            'name' => 'Standard Steel Fabricators',
            'company' => 'Standard Group',
            'phone' => '01912345678',
            'opening_balance' => 0.00,
            'status' => 'active',
        ]);

        $this->warehouse = Warehouse::create([
            'name' => 'Dhaka Depot',
            'location' => 'Tejgaon',
            'status' => 'active',
        ]);

        $this->vendor = Vendor::create([
            'name' => 'Global Steels',
            'company' => 'Global Steels Ltd',
            'phone' => '01611111111',
            'opening_balance' => 0.00,
            'status' => 'active',
        ]);

        $this->lot = Lot::create([
            'lot_number' => 'LOT-2026-002',
            'vendor_id' => $this->vendor->id,
            'status' => 'active',
        ]);

        $this->coil = Coil::create([
            'coil_number' => 'COIL-DH-01',
            'lot_id' => $this->lot->id,
            'vendor_id' => $this->vendor->id,
            'warehouse_id' => $this->warehouse->id,
            'thickness' => 3.00,
            'width' => 1200.00,
            'gross_weight' => 10.000,
            'tare_weight' => 0.000,
            'net_weight' => 10.000,
            'remaining_weight' => 10.000,
            'rate_per_ton' => 90000.00,
            'total_price' => 900000.00,
            'status' => 'in_stock',
            'created_by' => $this->admin->id,
        ]);
    }

    public function test_sale_creation_and_customer_balance_impact(): void
    {
        $sale = Sale::create([
            'order_no' => 'INV-202610-0001',
            'customer_id' => $this->customer->id,
            'order_date' => now()->toDateString(),
            'qty' => 4.000,
            'subtotal' => 400000.00,
            'total' => 400000.00,
            'payble' => 400000.00,
            'bill' => 400000.00,
            'discount' => 0.00,
            'advanced_payment' => 150000.00,
            'due_payment' => 250000.00,
            'payment_method' => 'cash',
            'sales_by' => $this->admin->id,
            'status' => 'partial',
            'warehouse_id' => $this->warehouse->id,
            'delivery_status' => 'delivered',
        ]);

        SalesItem::create([
            'order_id' => $sale->id,
            'coil_id' => $this->coil->id,
            'lot_id' => $this->lot->id,
            'unit_price' => 100000.00,
            'qty' => 4.000,
            'total_price' => 400000.00,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Payment::create([
            'customer_id' => $this->customer->id,
            'sale_id' => $sale->id,
            'amount' => 150000.00,
            'payment_date' => now()->toDateString(),
            'payment_type' => 'customer',
            'method' => 'cash',
        ]);

        $this->customer->refresh();

        $this->assertEquals(250000.00, $this->customer->sales_due);
        $this->assertEquals(250000.00, $this->customer->effective_due);
        $this->assertEquals(0.00, $this->customer->advance_credit);
    }

    public function test_sales_index_excludes_shop_sales(): void
    {
        $shop = Warehouse::create([
            'name' => 'Main Retail Shop',
            'type' => 'shop',
            'code' => 'SH-01',
            'status' => 'active',
        ]);

        $yardSale = Sale::create([
            'order_no' => 'YARD-SALE-001',
            'customer_id' => $this->customer->id,
            'order_date' => now()->toDateString(),
            'qty' => 1,
            'subtotal' => 50000,
            'total' => 50000,
            'payble' => 50000,
            'warehouse_id' => $this->warehouse->id,
        ]);

        $shopSale = Sale::create([
            'order_no' => 'SHOP-SALE-999',
            'customer_id' => $this->customer->id,
            'order_date' => now()->toDateString(),
            'qty' => 1,
            'subtotal' => 30000,
            'total' => 30000,
            'payble' => 30000,
            'warehouse_id' => $shop->id,
        ]);

        $response = $this->actingAs($this->admin)->get(route('sales.index'));
        $response->assertStatus(200);
        $response->assertSee('YARD-SALE-001');
        $response->assertDontSee('SHOP-SALE-999');
    }

    public function test_sale_creation_with_delivery_charge_always_links_to_grand_total(): void
    {
        $saleService = app(\App\Services\SaleService::class);

        // Subtotal: 2 * 100,000 = 200,000. Delivery: 2,500. Advanced: 50,000.
        // Delivery always links to total (202,500), payble (202,500), and due (152,500).
        $sale = $saleService->createSale([
            'client_type' => 'existing',
            'existing_client_id' => $this->customer->id,
            'warehouse_id' => $this->warehouse->id,
            'order_date' => now()->toDateString(),
            'payment_method' => 'cash',
            'delivery_charge' => 2500.00,
            'advanced_payment' => 50000.00,
            'coil_id' => [$this->coil->id],
            'qty' => [2.000],
            'unit_price' => [100000.00],
        ]);

        $this->assertEquals(2500.00, (float)$sale->delivery_charge);
        $this->assertEquals(200000.00, (float)$sale->subtotal);
        $this->assertEquals(202500.00, (float)$sale->total);
        $this->assertEquals(202500.00, (float)$sale->payble);
        $this->assertEquals(152500.00, (float)$sale->due_payment);
    }

    public function test_sale_edit_page_and_update_preserves_custom_size(): void
    {
        $saleService = app(\App\Services\SaleService::class);

        $sale = $saleService->createSale([
            'client_type' => 'existing',
            'existing_client_id' => $this->customer->id,
            'warehouse_id' => $this->warehouse->id,
            'order_date' => now()->toDateString(),
            'payment_method' => 'cash',
            'custom_size' => ['4x8 ft special cut'],
            'advanced_payment' => 0.00,
            'coil_id' => [$this->coil->id],
            'qty' => [1.000],
            'unit_price' => [100000.00],
        ]);

        $this->assertEquals('4x8 ft special cut', $sale->items->first()->custom_size);

        // Edit page loads and displays existing custom size in the table row
        $response = $this->actingAs($this->admin)->get(route('sales.edit', $sale->id));
        $response->assertStatus(200);
        $response->assertSee('value="4x8 ft special cut"', false);

        // Update with modified custom size
        $updateResponse = $this->actingAs($this->admin)->put(route('sales.update', $sale->id), [
            'client_type' => 'existing',
            'existing_client_id' => $this->customer->id,
            'warehouse_id' => $this->warehouse->id,
            'delivery_status' => 'delivered',
            'qty' => [1.000],
            'unit_price' => [100000.00],
            'coil_id' => [$this->coil->id],
            'custom_size' => ['4x10 ft custom sheet'],
            'payment_method' => 'cash',
            'advanced_payment' => 0.00,
        ]);

        $updateResponse->assertRedirect(route('sales.show', $sale->id));
        $sale->refresh();
        $this->assertEquals('4x10 ft custom sheet', $sale->items->first()->custom_size);
    }

    public function test_sale_return_restocks_coil_and_updates_balance(): void
    {
        $saleService = app(\App\Services\SaleService::class);

        // 1. Create a sale
        $initialWeight = (float)$this->coil->remaining_weight; // e.g. 5.000
        $sale = $saleService->createSale([
            'client_type' => 'existing',
            'existing_client_id' => $this->customer->id,
            'warehouse_id' => $this->warehouse->id,
            'order_date' => now()->toDateString(),
            'payment_method' => 'cash',
            'advanced_payment' => 200000.00,
            'coil_id' => [$this->coil->id],
            'qty' => [2.000],
            'unit_price' => [100000.00],
        ]);

        $this->coil->refresh();
        $this->assertEquals($initialWeight - 2.000, (float)$this->coil->remaining_weight);

        $salesItem = $sale->items->first();

        // 2. Create bank for refund
        $bank = \App\Models\BankDetail::create([
            'bank_name' => 'City Bank',
            'account_name' => 'Steel Corp',
            'account_number' => '1234567890',
            'opening_balance' => 500000.00,
            'current_balance' => 500000.00,
            'is_active' => true,
        ]);

        // 3. Create return request
        $return = \App\Models\ProductReturn::create([
            'sale_id' => $sale->id,
            'customer_id' => $this->customer->id,
            'return_date' => now()->toDateString(),
            'status' => 'pending',
            'reason' => 'Customer requested return of 1 unit',
            'total_refund_amount' => 100000.00,
        ]);

        \App\Models\ReturnItem::create([
            'return_id' => $return->id,
            'sales_item_id' => $salesItem->id,
            'quantity' => 1.000,
            'unit_price' => 100000.00,
            'total_price' => 100000.00,
            'condition' => 'good',
        ]);

        // 4. Approve Return with Bank refund
        $return->approve($this->admin->id, [
            'payment_method' => 'bank',
            'bank_detail_id' => $bank->id,
            'transaction_ref' => 'TRX-RET-001',
        ]);

        // 5. Assert Coil is restocked
        $this->coil->refresh();
        $this->assertEquals($initialWeight - 1.000, (float)$this->coil->remaining_weight);

        // 6. Assert Bank balance is properly updated
        $bank->refresh();
        $this->assertEquals(400000.00, (float)$bank->current_balance);

        // 7. Assert Sale is adjusted
        $sale->refresh();
        $this->assertEquals(100000.00, (float)$sale->payble);
        $this->assertEquals(0.00, (float)$sale->due_payment);
        $this->assertEquals('paid', $sale->status);
    }

    public function test_sale_records_coil_type_full_coil_and_split(): void
    {
        $response = $this->actingAs($this->admin)->post(route('sales.store'), [
            'client_type'        => 'existing',
            'existing_client_id' => $this->customer->id,
            'warehouse_id'       => $this->warehouse->id,
            'delivery_status'    => 'delivered',
            'order_date'         => now()->toDateString(),
            'coil_id'            => [$this->coil->id],
            'lot_id'             => [$this->lot->id],
            'custom_size'        => ['4x8 ft full'],
            'coil_type'          => ['full_coil'],
            'qty'                => [10.000],
            'unit_price'         => [95000.00],
            'subTotal'           => 950000.00,
            'discount'           => 0.00,
            'grandTotal'         => 950000.00,
            'advanced_payment'   => 950000.00,
            'payment_method'     => 'cash',
        ]);

        $response->assertRedirect();

        $item = SalesItem::where('coil_id', $this->coil->id)->latest()->first();
        $this->assertNotNull($item);
        $this->assertEquals('full_coil', $item->coil_type);

        $showResponse = $this->actingAs($this->admin)->get(route('sales.show', $item->order_id));
        $showResponse->assertStatus(200);
        $showResponse->assertSee('আস্ত কয়েল ডেলিভারি');
    }

    public function test_sale_requires_coil_type_for_each_item(): void
    {
        $response = $this->actingAs($this->admin)
            ->from(route('sales.create'))
            ->post(route('sales.store'), [
                'client_type'        => 'existing',
                'existing_client_id' => $this->customer->id,
                'warehouse_id'       => $this->warehouse->id,
                'delivery_status'    => 'delivered',
                'order_date'         => now()->toDateString(),
                'coil_id'            => [$this->coil->id],
                'lot_id'             => [$this->lot->id],
                'custom_size'        => ['4x8 ft'],
                // coil_type intentionally omitted: must be rejected
                'qty'                => [10.000],
                'unit_price'         => [95000.00],
                'subTotal'           => 950000.00,
                'grandTotal'         => 950000.00,
                'advanced_payment'   => 950000.00,
                'payment_method'     => 'cash',
            ]);

        $response->assertSessionHasErrors(['coil_type', 'coil_type.0']);
        $this->assertDatabaseMissing('sales_items', ['coil_id' => $this->coil->id]);
    }
}



