<?php

use App\Models\Category;
use App\Models\Item;
use App\Models\MainStock;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Shop;
use App\Models\ShopStock;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('products default to hidden from POS added components and owner can enable individual items', function () {
    $owner = User::create([
        'name' => 'Owner',
        'email' => 'owner@poscomp.test',
        'password' => bcrypt('password'),
        'role' => 'owner',
    ]);

    $shopA = Shop::create(['shop_name' => 'City Branch', 'location' => 'City']);
    $shopB = Shop::create(['shop_name' => 'Mall Branch', 'location' => 'Mall']);

    $sellerA = User::create([
        'name' => 'Seller A',
        'email' => 'sellera@poscomp.test',
        'password' => bcrypt('password'),
        'role' => 'seller',
        'shop_id' => $shopA->id,
    ]);

    $sellerB = User::create([
        'name' => 'Seller B',
        'email' => 'sellerb@poscomp.test',
        'password' => bcrypt('password'),
        'role' => 'seller',
        'shop_id' => $shopB->id,
    ]);

    $cat = Category::create(['category_name' => 'Hardware']);
    $laptop = Item::create(['item_name' => 'HP Laptop', 'category_id' => $cat->id]);
    $ram = Item::create(['item_name' => '8GB RAM', 'category_id' => $cat->id]);
    $printer = Item::create(['item_name' => 'Laser Printer', 'category_id' => $cat->id]);

    expect($laptop->is_pos_component)->toBeFalse();
    expect($ram->is_pos_component)->toBeFalse();

    // Stock items in Shop A (Owner Stock + Admin Stock) and Shop B (Admin Stock only)
    foreach ([$laptop, $ram, $printer] as $it) {
        ShopStock::create([
            'shop_id' => $shopA->id,
            'item_id' => $it->id,
            'quantity' => 5,
            'remaining_quantity' => 5,
            'buying_price' => 10000,
            'selling_price' => 15000,
            'allow_components' => true,
            'is_sellable' => true,
            'is_admin_stock' => false,
        ]);
    }

    // Shop A also has RAM in Admin Stock
    ShopStock::create([
        'shop_id' => $shopA->id,
        'item_id' => $ram->id,
        'quantity' => 3,
        'remaining_quantity' => 3,
        'buying_price' => 10000,
        'selling_price' => 15000,
        'is_sellable' => true,
        'is_admin_stock' => true,
    ]);

    // Shop B only has RAM in Admin Stock (no owner stock of RAM, and Printer in owner stock)
    ShopStock::create([
        'shop_id' => $shopB->id,
        'item_id' => $ram->id,
        'quantity' => 4,
        'remaining_quantity' => 4,
        'buying_price' => 10000,
        'selling_price' => 15000,
        'is_sellable' => true,
        'is_admin_stock' => true,
    ]);
    ShopStock::create([
        'shop_id' => $shopB->id,
        'item_id' => $printer->id,
        'quantity' => 2,
        'remaining_quantity' => 2,
        'buying_price' => 50000,
        'selling_price' => 70000,
        'is_sellable' => true,
        'is_admin_stock' => false,
    ]);

    // Before enabling: POS shows 0 available components in Shop A
    $respBefore = $this->actingAs($sellerA)->get(route('sales.create'));
    $respBefore->assertOk();
    expect($respBefore->viewData('availablePosComponents'))->toHaveCount(0);

    // Owner enables RAM individually
    $toggleResp = $this->actingAs($owner)->patchJson(route('items.toggle-pos-component', $ram), [
        'enabled' => true,
    ]);
    $toggleResp->assertOk()->assertJson(['success' => true, 'enabled' => true]);
    expect($ram->fresh()->is_pos_component)->toBeTrue();

    // Shop A POS sees RAM for BOTH Shop Stock (5) and Admin Stock (3), and NEVER sees Printer or Laptop
    $respA = $this->actingAs($sellerA)->get(route('sales.create'));
    $respA->assertOk();
    $compsA = $respA->viewData('availablePosComponents');
    expect($compsA)->toHaveCount(2);
    expect($compsA->pluck('item_id')->unique()->all())->toBe([$ram->id]);
    expect($compsA->firstWhere('is_admin_stock', false)['stock'])->toBe(5);
    expect($compsA->firstWhere('is_admin_stock', true)['stock'])->toBe(3);

    // Shop B POS automatically gets RAM across all shops because it exists in Shop B's Admin Stock!
    $respB = $this->actingAs($sellerB)->get(route('sales.create'));
    $respB->assertOk();
    $compsB = $respB->viewData('availablePosComponents');
    expect($compsB)->toHaveCount(1);
    expect($compsB->first()['item_id'])->toBe($ram->id);
    expect($compsB->first()['is_admin_stock'])->toBeTrue();
    expect($compsB->first()['stock'])->toBe(4);
});

test('owner can select multiple items in bulk to enable or disable POS component visibility', function () {
    $owner = User::create([
        'name' => 'Owner',
        'email' => 'owner_bulk@poscomp.test',
        'password' => bcrypt('password'),
        'role' => 'owner',
    ]);

    $cat = Category::create(['category_name' => 'Parts']);
    $item1 = Item::create(['item_name' => 'SSD 256GB', 'category_id' => $cat->id]);
    $item2 = Item::create(['item_name' => 'SSD 512GB', 'category_id' => $cat->id]);
    $item3 = Item::create(['item_name' => 'Monitor 24"', 'category_id' => $cat->id]);

    // Enable item1 and item2 together
    $res = $this->actingAs($owner)->postJson(route('items.bulk-pos-component'), [
        'item_ids' => [$item1->id, $item2->id],
        'enabled' => true,
    ]);

    $res->assertOk()->assertJson(['success' => true, 'enabled' => true, 'count' => 2]);
    expect($item1->fresh()->is_pos_component)->toBeTrue();
    expect($item2->fresh()->is_pos_component)->toBeTrue();
    expect($item3->fresh()->is_pos_component)->toBeFalse();

    // Disable item1 and item2 together
    $resOff = $this->actingAs($owner)->postJson(route('items.bulk-pos-component'), [
        'item_ids' => [$item1->id, $item2->id],
        'enabled' => false,
    ]);

    $resOff->assertOk()->assertJson(['success' => true, 'enabled' => false, 'count' => 2]);
    expect($item1->fresh()->is_pos_component)->toBeFalse();
    expect($item2->fresh()->is_pos_component)->toBeFalse();
});

test('owner can enable or disable POS components by category and new items inherit category setting', function () {
    $owner = User::create([
        'name' => 'Owner',
        'email' => 'owner_cat@poscomp.test',
        'password' => bcrypt('password'),
        'role' => 'owner',
    ]);

    $catRam = Category::create(['category_name' => 'RAM Modules']);
    $catPrinters = Category::create(['category_name' => 'Printers']);

    $ram4 = Item::create(['item_name' => '4GB RAM', 'category_id' => $catRam->id]);
    $ram8 = Item::create(['item_name' => '8GB RAM', 'category_id' => $catRam->id]);
    $printer = Item::create(['item_name' => 'HP Printer', 'category_id' => $catPrinters->id]);

    // Enable entire RAM Modules category from Products page endpoint
    $res = $this->actingAs($owner)->postJson(route('items.category-pos-component'), [
        'category_id' => $catRam->id,
        'enabled' => true,
    ]);

    $res->assertOk()->assertJson(['success' => true, 'affected_items' => 2]);
    expect($catRam->fresh()->is_pos_component)->toBeTrue();
    expect($ram4->fresh()->is_pos_component)->toBeTrue();
    expect($ram8->fresh()->is_pos_component)->toBeTrue();
    expect($printer->fresh()->is_pos_component)->toBeFalse();

    // New item created under enabled category (without explicit field) inherits true
    $this->actingAs($owner)->post(route('items.store'), [
        'item_name' => '16GB RAM',
        'category_id' => $catRam->id,
    ])->assertRedirect(route('items.index'));

    $ram16 = Item::where('item_name', '16GB RAM')->firstOrFail();
    expect($ram16->is_pos_component)->toBeTrue();

    // Disable via Categories page toggle endpoint
    $catToggle = $this->actingAs($owner)->patchJson(route('categories.toggle-pos-component', $catRam), [
        'enabled' => false,
    ]);
    $catToggle->assertOk()->assertJson(['success' => true, 'affected_items' => 3]);
    expect($catRam->fresh()->is_pos_component)->toBeFalse();
    expect($ram4->fresh()->is_pos_component)->toBeFalse();
    expect($ram8->fresh()->is_pos_component)->toBeFalse();
    expect($ram16->fresh()->is_pos_component)->toBeFalse();
});

test('non-owners cannot access owner POS component customization routes', function () {
    $shop = Shop::create(['shop_name' => 'Shop X', 'location' => 'Dodoma']);
    $admin = User::create([
        'name' => 'Shop Admin',
        'email' => 'admin_unauth@poscomp.test',
        'password' => bcrypt('password'),
        'role' => 'shop_admin',
        'shop_id' => $shop->id,
    ]);

    $cat = Category::create(['category_name' => 'Accessories']);
    $item = Item::create(['item_name' => 'HDMI Cable', 'category_id' => $cat->id]);

    $this->actingAs($admin)->patchJson(route('items.toggle-pos-component', $item), ['enabled' => true])->assertStatus(403);
    $this->actingAs($admin)->postJson(route('items.bulk-pos-component'), ['item_ids' => [$item->id], 'enabled' => true])->assertStatus(403);
    $this->actingAs($admin)->postJson(route('items.category-pos-component'), ['category_id' => $cat->id, 'enabled' => true])->assertStatus(403);
    $this->actingAs($admin)->patchJson(route('categories.toggle-pos-component', $cat), ['enabled' => true])->assertStatus(403);
});

test('availableComponents and addComponent reject items not enabled as POS components', function () {
    $shop = Shop::create(['shop_name' => 'Branch 1', 'location' => 'Arusha']);
    $seller = User::create([
        'name' => 'Seller 1',
        'email' => 'seller_guard@poscomp.test',
        'password' => bcrypt('password'),
        'role' => 'seller',
        'shop_id' => $shop->id,
    ]);

    $cat = Category::create(['category_name' => 'Mixed']);
    $desktop = Item::create(['item_name' => 'Desktop PC', 'category_id' => $cat->id]);
    $enabledCable = Item::create(['item_name' => 'Power Cable', 'category_id' => $cat->id, 'is_pos_component' => true]);
    $disabledPrinter = Item::create(['item_name' => 'Office Printer', 'category_id' => $cat->id, 'is_pos_component' => false]);

    foreach ([$desktop, $enabledCable, $disabledPrinter] as $it) {
        ShopStock::create([
            'shop_id' => $shop->id,
            'item_id' => $it->id,
            'quantity' => 5,
            'remaining_quantity' => 5,
            'buying_price' => 10000,
            'selling_price' => 20000,
            'allow_components' => $it->id === $desktop->id,
            'is_sellable' => true,
            'is_admin_stock' => false,
        ]);
    }

    $sale = Sale::create([
        'shop_id' => $shop->id,
        'seller_id' => $seller->id,
        'customer_name' => 'Test Buyer',
        'payment_method' => 'cash',
        'total_amount' => 20000,
        'sale_date' => today(),
        'status' => 'completed',
        'is_admin_stock' => false,
    ]);

    $saleItem = SaleItem::create([
        'sale_id' => $sale->id,
        'item_id' => $desktop->id,
        'quantity' => 1,
        'selling_price' => 20000,
        'owner_cost_price' => 10000,
        'owner_realized_sp' => 20000,
        'shop_cost_price' => 10000,
        'shop_realized_sp' => 20000,
        'is_admin_stock' => false,
    ]);

    $availResp = $this->actingAs($seller)->getJson(route('sales.available-components', [
        'sale' => $sale->id,
        'saleItem' => $saleItem->id,
    ]));
    $availResp->assertOk();
    $itemIds = collect($availResp->json('items'))->pluck('id')->all();
    expect($itemIds)->toBe([$enabledCable->id]);

    // Attempting to add disabled printer is rejected with 422
    $rejectResp = $this->actingAs($seller)->postJson(route('sales.add-component', [
        'sale' => $sale->id,
        'saleItem' => $saleItem->id,
    ]), [
        'component_item_id' => $disabledPrinter->id,
        'quantity' => 1,
    ]);
    $rejectResp->assertStatus(422)->assertJson(['success' => false]);
});
