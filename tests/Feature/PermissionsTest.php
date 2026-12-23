<?php

namespace Tests\Feature;

use App\Enums\MerchantPermission;
use App\Models\Customer;
use App\Models\MerchantUser;
use App\Notifications\Inbox;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as Router;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\MakesOrders;
use Tests\TestCase;

/**
 * Every merchant panel page × the five staff permissions and the primary account, and
 * every super admin page without the admin signed in (docs/10-testing.md, part 2).
 */
class PermissionsTest extends TestCase
{
    use MakesOrders;

    /**
     * The pages of docs/13-merchant.md part 2, docs/06-orders.md part 10 and
     * docs/07-payments-shipping.md (payouts). null: every account; "primary": the
     * merchant's own account only; "redirect": the status pages, which send an
     * approved store on, and the link of one notification, which goes to its page.
     */
    private const PAGES = [
        'merchant.home' => null,
        'merchant.account' => null,
        'merchant.password' => null,
        'merchant.status' => 'redirect',
        'merchant.status.edit' => 'redirect',
        'merchant.products' => 'products',
        'merchant.products.create' => 'products',
        'merchant.products.show' => 'products',
        'merchant.products.edit' => 'products',
        'merchant.orders' => 'orders',
        'merchant.orders.show' => 'orders',
        'merchant.orders.print' => 'orders',
        'merchant.reports' => 'reports',
        'merchant.payouts' => 'reports',
        // Reports, statement and item cards (docs/16-reports.md).
        'merchant.reports.export' => 'reports',
        'merchant.payouts.export' => 'reports',
        'merchant.low-stock' => 'reports',
        'merchant.low-stock.export' => 'reports',
        'merchant.stock' => 'products',
        'merchant.stock.export' => 'products',
        'merchant.store' => 'store',
        'merchant.store.changes' => 'store',
        'merchant.shipping' => 'store',
        'merchant.staff' => 'primary',
        'merchant.staff.create' => 'primary',
        'merchant.staff.edit' => 'primary',
        'merchant.notifications' => null,
        'merchant.notifications.open' => 'redirect',
    ];

    /** @return iterable<string, array{string, string, ?string}> */
    public static function pages(): iterable
    {
        $accounts = ['primary', ...array_map(fn (MerchantPermission $p) => $p->value, MerchantPermission::cases())];
        foreach (self::PAGES as $page => $needs) {
            foreach ($accounts as $account) {
                yield $page.' as '.$account => [$page, $account, $needs];
            }
        }
    }

    public function test_the_list_covers_every_merchant_panel_page(): void
    {
        $panel = collect(Router::getRoutes()->getRoutes())
            ->filter(fn (Route $r) => in_array('auth:merchant', $r->gatherMiddleware(), true) && in_array('GET', $r->methods(), true))
            ->map(fn (Route $r) => $r->getName())->sort()->values()->all();
        $listed = array_keys(self::PAGES);
        sort($listed);

        $this->assertSame($listed, $panel);
    }

    #[DataProvider('pages')]
    public function test_merchant_page(string $page, string $account, ?string $needs): void
    {
        $merchant = $this->taxedMerchant();
        $order = $this->placeOrder(['TF-POT' => 1]);
        $this->confirm($order); // the merchant sees it once the store confirms it (docs/15-pre-launch.md, part 20)
        $product = $merchant->products()->sole();
        $other = $merchant->users()->create(['name' => 'موظف ثاني', 'email' => 'other@example.test', 'phone' => '01058888888', 'password' => 'secret123', 'permissions' => ['products']]);
        $other->forceFill(['is_primary' => false])->save();

        if ($account === 'primary') {
            $user = $merchant->users()->where('is_primary', true)->sole();
        } else {
            $user = $merchant->users()->create(['name' => 'فهد', 'email' => 'staff@example.test', 'phone' => '01059999999', 'password' => 'secret123', 'permissions' => [$account]]);
            $user->forceFill(['is_primary' => false])->save();
        }

        $params = match ($page) {
            'merchant.products.show', 'merchant.products.edit' => ['product' => $product->id],
            'merchant.orders.show', 'merchant.orders.print' => ['number' => $order->number],
            'merchant.staff.edit' => ['staff' => $other->id],
            'merchant.stock', 'merchant.stock.export' => ['variant' => $product->variants()->first()->id],
            'merchant.notifications.open' => ['id' => DatabaseNotification::query()->forceCreate([
                'id' => (string) Str::uuid7(), 'type' => Inbox::TYPE, 'notifiable_type' => $user->getMorphClass(), 'notifiable_id' => $user->id,
                'permission' => $account, 'data' => ['key' => 'notifications.title', 'params' => [], 'url' => '/merchant'],
            ])->id],
            default => [],
        };
        $response = $this->actingAs($user, 'merchant')->get(route($page, $params));

        $allowed = match ($needs) {
            null => true,
            'primary' => $account === 'primary',
            default => $account === 'primary' || $account === $needs,
        };
        match (true) {
            $needs === 'redirect' => $response->assertRedirect(),
            $allowed => $response->assertOk(),
            default => $response->assertForbidden(),
        };
    }

    /** @return list<Route> */
    private function adminPanel(): array
    {
        return array_values(array_filter(Router::getRoutes()->getRoutes(), fn (Route $r) => in_array('auth:admin', $r->gatherMiddleware(), true)));
    }

    public function test_admin_pages_send_everyone_but_the_admin_to_the_admin_sign_in(): void
    {
        $merchant = $this->taxedMerchant();
        $customer = Customer::query()->forceCreate(['phone' => '01051234567', 'name' => 'نورة']);
        $routes = $this->adminPanel();
        $this->assertGreaterThan(20, count($routes));

        foreach ([null, $merchant->users()->sole(), $customer] as $who) {
            $this->flushSession();
            if ($who instanceof MerchantUser) {
                $this->actingAs($who, 'merchant');
            } elseif ($who instanceof Customer) {
                $this->actingAs($who, 'customer');
            }
            foreach ($routes as $route) {
                $uri = '/'.preg_replace('/\{[^}]+\}/', '1', $route->uri());
                $method = in_array('GET', $route->methods(), true) ? 'GET' : $route->methods()[0];
                $label = $method.' '.$uri.' as '.($who ? class_basename($who) : 'guest');

                $response = $this->call($method, $uri);
                $this->assertSame(302, $response->getStatusCode(), $label);
                $this->assertSame(route('login'), $response->headers->get('Location'), $label);
            }
        }
    }
}
