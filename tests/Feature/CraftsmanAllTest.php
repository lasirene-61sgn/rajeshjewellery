<?php

namespace Tests\Feature;

use App\Exports\CraftsmanAllExport;
use App\Models\Admin;
use App\Models\Craftsman;
use App\Models\WorkOrder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Maatwebsite\Excel\Facades\Excel;
use Tests\TestCase;

class CraftsmanAllTest extends TestCase
{
    use DatabaseTransactions;

    public function test_craftsman_all_groups_by_craftsman_design_code_weight_length_and_size(): void
    {
        $admin = Admin::create([
            'name'      => 'Admin CraftsmanAll',
            'email'     => 'admin_ca_' . uniqid() . '@example.com',
            'password'  => Hash::make('secret123'),
            'is_active' => true,
        ]);

        $craftsman = Craftsman::create([
            'name'      => 'CA Artisan ' . uniqid(),
            'email'     => 'ca_art_' . uniqid() . '@example.com',
            'mobile'    => '96' . rand(10000000, 99999999),
            'password'  => Hash::make('secret123'),
            'is_active' => true,
        ]);

        // Two matching orders (same craftsman + design_code + weight + length + size) across different statuses
        WorkOrder::create([
            'work_order_no'   => 'WO-CA-1-' . uniqid(),
            'reference_no'    => 'REF-CA-01',
            'product_name'    => 'Gold Chain',
            'design_code'     => 'DC-CA-100',
            'design_nickname' => 'Peacock',
            'target_weight'   => 10.500,
            'length'          => '18 inch',
            'size'            => '14',
            'quantity'        => 1,
            'craftsman_id'    => $craftsman->id,
            'status'          => 'allocated',
            'created_at'      => '2026-12-05 10:00:00',
        ]);

        WorkOrder::create([
            'work_order_no'   => 'WO-CA-2-' . uniqid(),
            'reference_no'    => 'REF-CA-02',
            'product_name'    => 'Gold Chain',
            'design_code'     => 'DC-CA-100',
            'design_nickname' => 'Peacock',
            'target_weight'   => 10.500,
            'length'          => '18 inch',
            'size'            => '14',
            'quantity'        => 2,
            'craftsman_id'    => $craftsman->id,
            'status'          => 'completed',
            'created_at'      => '2026-12-05 14:00:00',
        ]);

        // Same design code but different weight/size must be a separate row
        WorkOrder::create([
            'work_order_no'   => 'WO-CA-3-' . uniqid(),
            'reference_no'    => 'REF-CA-03',
            'product_name'    => 'Gold Chain',
            'design_code'     => 'DC-CA-100',
            'design_nickname' => 'Peacock',
            'target_weight'   => 12.000,
            'length'          => '18 inch',
            'size'            => '16',
            'quantity'        => 1,
            'craftsman_id'    => $craftsman->id,
            'status'          => 'in_process',
            'created_at'      => '2026-12-06 10:00:00',
        ]);

        $response = $this->actingAs($admin, 'admin')->get(route('admin.work_orders.craftsman-all', [
            'craftsman_id' => $craftsman->id,
            'from_date'    => '2026-12-01',
            'to_date'      => '2026-12-10',
        ]));

        $response->assertOk()
            ->assertViewIs('admin.work_orders.craftsman_all')
            ->assertSee('REF-CA-01, REF-CA-02')
            ->assertSee('REF-CA-03')
            ->assertViewHas('summary', [
                'total_craftsmen' => 1,
                'total_groups'    => 2,
                'total_orders'    => 3,
                'total_quantity'  => 4,
            ]);

        $printRes = $this->actingAs($admin, 'admin')->get(route('admin.work_orders.craftsman-all.print', [
            'craftsman_id' => $craftsman->id,
        ]));
        $printRes->assertOk()
            ->assertViewIs('admin.work_orders.craftsman_all_print')
            ->assertSee('DC-CA-100');

        Excel::fake();
        $exportRes = $this->actingAs($admin, 'admin')->get(route('admin.work_orders.craftsman-all.export', [
            'craftsman_id' => $craftsman->id,
        ]));
        $exportRes->assertSuccessful();
        Excel::assertDownloaded(function (CraftsmanAllExport $export) {
            $rows = $export->collection();

            return $rows->count() === 2
                && $rows[0]['display_design_code'] === 'DC-CA-100'
                && $rows[0]['display_design_order_count'] === 3
                && $rows[0]['display_design_total_quantity'] === 4
                && $rows[1]['display_design_code'] === ''
                && $rows[1]['display_design_order_count'] === null
                && $rows[1]['display_design_total_quantity'] === null;
        });
    }

    public function test_craftsman_all_filters_by_selected_status_tab_for_view_print_and_export(): void
    {
        $admin = Admin::create([
            'name'      => 'Admin CraftsmanTab',
            'email'     => 'admin_catab_' . uniqid() . '@example.com',
            'password'  => Hash::make('secret123'),
            'is_active' => true,
        ]);

        $craftsman = Craftsman::create([
            'name'      => 'Tab Artisan ' . uniqid(),
            'email'     => 'tab_art_' . uniqid() . '@example.com',
            'mobile'    => '95' . rand(10000000, 99999999),
            'password'  => Hash::make('secret123'),
            'is_active' => true,
        ]);

        WorkOrder::create([
            'work_order_no' => 'WO-TAB-ALLOC-' . uniqid(),
            'reference_no'  => 'REF-ONLY-ALLOCATED',
            'product_name'  => 'Gold Ring',
            'design_code'   => 'DC-TAB-101',
            'target_weight' => 5.500,
            'size'          => '12',
            'quantity'      => 2,
            'craftsman_id'  => $craftsman->id,
            'status'        => 'allocated',
        ]);

        WorkOrder::create([
            'work_order_no' => 'WO-TAB-COMP-' . uniqid(),
            'reference_no'  => 'REF-ONLY-COMPLETED',
            'product_name'  => 'Gold Ring',
            'design_code'   => 'DC-TAB-101',
            'target_weight' => 5.500,
            'size'          => '12',
            'quantity'      => 3,
            'craftsman_id'  => $craftsman->id,
            'status'        => 'completed',
        ]);

        // Index page Allocated tab should link Craftsman All with tab=allocated
        $indexRes = $this->actingAs($admin, 'admin')->get(route('admin.work_orders.index', [
            'tab' => 'allocated',
        ]));
        $indexRes->assertOk()
            ->assertSee('tab=allocated', false);

        // Craftsman All with tab=allocated shows only allocated status
        $viewRes = $this->actingAs($admin, 'admin')->get(route('admin.work_orders.craftsman-all', [
            'craftsman_id' => $craftsman->id,
            'tab'          => 'allocated',
        ]));
        $viewRes->assertOk()
            ->assertSee('REF-ONLY-ALLOCATED')
            ->assertDontSee('REF-ONLY-COMPLETED')
            ->assertViewHas('currentTab', 'allocated')
            ->assertViewHas('summary', [
                'total_craftsmen' => 1,
                'total_groups'    => 1,
                'total_orders'    => 1,
                'total_quantity'  => 2,
            ]);

        // Print PDF with tab=allocated shows only allocated status
        $printRes = $this->actingAs($admin, 'admin')->get(route('admin.work_orders.craftsman-all.print', [
            'craftsman_id' => $craftsman->id,
            'tab'          => 'allocated',
        ]));
        $printRes->assertOk()
            ->assertSee('REF-ONLY-ALLOCATED')
            ->assertDontSee('REF-ONLY-COMPLETED')
            ->assertSee('Status:');

        // Excel export with tab=allocated exports only allocated status
        Excel::fake();
        $exportRes = $this->actingAs($admin, 'admin')->get(route('admin.work_orders.craftsman-all.export', [
            'craftsman_id' => $craftsman->id,
            'tab'          => 'allocated',
        ]));
        $exportRes->assertSuccessful();
        Excel::assertDownloaded(function (CraftsmanAllExport $export): bool {
            $rows = $export->collection();

            return $rows->count() === 1
                && $rows[0]['reference_numbers'] === 'REF-ONLY-ALLOCATED'
                && (int) $rows[0]['total_quantity'] === 2;
        });
    }
}
