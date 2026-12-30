<?php

namespace Tests\Feature;

use App\Admin\EraseCustomer;
use App\Enums\SpecialRequestStatus as S;
use App\Livewire\Admin\Settings;
use App\Livewire\Admin\SpecialRequestList;
use App\Livewire\Admin\SpecialRequestShow;
use App\Livewire\SpecialRequestForm;
use App\Livewire\TrackOrder;
use App\Mail\StoreMessage;
use App\Models\Admin;
use App\Models\AdminLog;
use App\Models\Customer;
use App\Models\Setting;
use App\Models\SpecialRequest;
use App\Notifications\Inbox;
use App\Orders\FreeShipping;
use App\Orders\OrderAlerts;
use App\Orders\SpecialRequests;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use RuntimeException;
use Tests\Concerns\MakesOrders;
use Tests\TestCase;

/** "Order from the Gulf" (docs/15-pre-launch.md, part 58, D-545 to D-550). */
class SpecialRequestsTest extends TestCase
{
    use MakesOrders;

    private function boss(): Admin
    {
        $admin = Admin::createPrimary(['name' => 'المدير', 'email' => 'boss@example.test', 'password' => 'secret123']);
        $this->actingAs($admin, 'admin')->withSession(['admin.seen' => now()->getTimestamp()]);

        return $admin;
    }

    private function buyer(string $email = 'sara@example.test'): Customer
    {
        return Customer::query()->forceCreate(['email' => $email, 'google_id' => 'g-'.$email, 'name' => 'سارة أحمد']);
    }

    private function form(array $values = []): Testable
    {
        $form = Livewire::test(SpecialRequestForm::class);
        foreach ($values + ['item' => 'ماكينة قهوة ديلونجي', 'name' => 'أحمد علي', 'phone' => '01012345678', 'city' => 'القاهرة'] as $key => $value) {
            $form->set($key, $value);
        }

        return $form;
    }

    private function request(array $values = []): SpecialRequest
    {
        return SpecialRequest::query()->create($values + ['number' => 5000 + SpecialRequest::query()->count(), 'item' => 'ماكينة قهوة ديلونجي', 'name' => 'أحمد علي', 'phone' => '01012345678', 'city' => 'القاهرة']);
    }

    public function test_the_page_tells_how_it_works_with_the_settings(): void
    {
        $this->get('/request')->assertOk()->assertSee('<h1 tabindex="-1" style="font-size:clamp(24px,3vw,32px)">اطلب من الخليج</h1>', false)->assertSeeLivewire(SpecialRequestForm::class)
            ->assertSee('عربوناً 50% من السعر')->assertSee('خلال 20 إلى 30 يوماً من دفع العربون')->assertSee('rel="canonical"', false);
        $this->get('/en/request')->assertOk()->assertSee('a deposit of 50% of the price')->assertSee('within 20 to 30 days of paying');

        Setting::write(SpecialRequests::PERCENT, '30');
        Setting::write(SpecialRequests::DAYS, '10 إلى 15 يوماً');
        $this->get('/request')->assertSee('عربوناً 30% من السعر')->assertSee('خلال 10 إلى 15 يوماً');
    }

    public function test_the_store_offers_it_in_the_menu_the_home_page_and_an_empty_search(): void
    {
        $link = 'href="'.url('/request').'"';
        $this->get('/products')->assertOk()->assertSee($link, false);
        $this->get('/')->assertOk()->assertSee('لم تجد ما تريده؟ اطلبه من الخليج')->assertSee('class="btn"', false);
        $this->get('/search?q=zzzz')->assertOk()->assertSee('href="'.url('/request').'?item=zzzz"', false)->assertSee('اطلبه من الخليج');
        $this->get('/search?q=قدر')->assertOk()->assertDontSee('?item=', false);
        $this->get('/request?item=zzzz')->assertOk()->assertSee('zzzz');
        $this->get('/request?item[]=x')->assertOk();
    }

    public function test_a_guest_sends_a_request_and_gets_its_number_and_whatsapp(): void
    {
        $this->boss();
        Setting::write('contact_whatsapp', '01099999999');
        $before = $this->placeOrder(['TF-001' => 1])->number;

        $this->form(['phone' => '+20 10 1234 5678', 'budget' => '٥٬٠٠٠'])->call('send')->assertHasErrors('budget');
        $this->form(['phone' => '+20 10 1234 5678', 'budget' => '٥٠٠٠'])->call('send')->assertHasNoErrors()->assertRedirect(route('request.show', $before + 1));

        $request = SpecialRequest::query()->sole();
        // One count with the orders, so a number is never both.
        $this->assertSame([$before + 1, '01012345678', '5000.000', S::New, null], [$request->number, $request->phone, $request->budget, $request->status, $request->customer_id]);
        $this->assertSame($before + 2, $this->placeOrder(['TF-001' => 1])->number);

        $text = rawurlencode('مرحباً، أرسلت طلباً خاصاً من الخليج رقم '.$request->number.': ماكينة قهوة ديلونجي');
        $this->get('/request/'.$request->number)->assertOk()->assertSee('استلمنا طلبك.')->assertSee('https://wa.me/201099999999?text='.$text, false)->assertSee('noindex', false);
        $this->get('/admin/notifications')->assertSee('طلب خاص جديد رقم '.$request->number.': ماكينة قهوة ديلونجي');
    }

    /** Part 58.11, D-560. */
    public function test_every_address_in_the_settings_hears_of_a_new_request(): void
    {
        Setting::write(OrderAlerts::KEY, 'info@example.test, boss@example.test');
        Mail::fake();
        $this->form(['item' => "ماكينة قهوة\nديلونجي", 'budget' => '5000'])->call('send')->assertHasNoErrors();
        $request = SpecialRequest::query()->sole();

        Mail::assertQueued(StoreMessage::class, 2);
        foreach (['info@example.test', 'boss@example.test'] as $email) {
            Mail::assertQueued(StoreMessage::class, fn (StoreMessage $m) => count($m->to) === 1 && $m->hasTo($email)
                && $m->title === 'طلب خاص جديد رقم '.$request->number
                && str_contains($m->lines[0], 'محافظة القاهرة') && array_slice($m->lines, 1) === ['المنتج: ماكينة قهوة ديلونجي', 'الميزانية: 5000.00 ج.م']
                && ! str_contains(implode(' ', $m->lines), $request->phone) && ! str_contains(implode(' ', $m->lines), $request->name)
                && $m->url === route('admin.requests.show', $request->number) && $m->button === 'افتح الطلب');
        }

        // From an English page, without a budget: the message is Arabic too, and the page stays English.
        Mail::fake();
        app()->setLocale('en');
        $this->form()->call('send')->assertHasNoErrors();
        $this->assertSame('en', app()->getLocale());
        app()->setLocale('ar');
        Mail::assertQueued(StoreMessage::class, fn (StoreMessage $m) => str_starts_with($m->title, 'طلب خاص جديد رقم ') && count($m->lines) === 2 && $m->button === 'افتح الطلب');

        // The store's own steps after that send nothing.
        $this->boss();
        Mail::fake();
        app(SpecialRequests::class)->quote($request, '4200');
        Mail::assertNothingQueued();
    }

    public function test_no_address_or_a_failed_email_does_not_stop_a_request(): void
    {
        Mail::fake();
        $this->form()->call('send')->assertHasNoErrors();
        Mail::assertNothingQueued();

        Setting::write(OrderAlerts::KEY, 'info@example.test');
        Mail::shouldReceive('to')->once()->andThrow(new RuntimeException('down'));
        $this->form()->call('send')->assertHasNoErrors()->assertRedirect();
        $this->assertSame(2, SpecialRequest::query()->count());
    }

    public function test_the_fields_are_checked(): void
    {
        $this->form(['item' => ' ', 'name' => 'أ', 'phone' => '123', 'city' => 'الرياض', 'budget' => 'كثير'])->call('send')
            ->assertHasErrors(['item', 'name', 'phone', 'city', 'budget'])->assertSee('اكتب اسم المنتج أو رابطه');
        $this->form(['item' => str_repeat('أ', 501)])->call('send')->assertHasErrors('item');
        $this->assertSame(0, SpecialRequest::query()->count());
    }

    public function test_the_photo_is_kept_as_a_clean_private_copy(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        $this->boss();
        $this->form()->set('photo', UploadedFile::fake()->create('a.pdf', 10, 'application/pdf'))->assertHasErrors('photo')->assertSet('photo', null);
        $this->form()->set('photo', UploadedFile::fake()->image('big.jpg')->size(SpecialRequestForm::PHOTO_MAX_KB + 1))->assertHasErrors('photo')->assertSee('أكبر من 5 ميجابايت');

        $this->form()->set('photo', UploadedFile::fake()->image('a.png', 2400, 1200))->assertSee('أُرفقت الصورة.')->call('send')->assertHasNoErrors();
        $request = SpecialRequest::query()->sole();
        $this->assertMatchesRegularExpression('~^special-requests/[A-Za-z0-9]{40}\.jpg$~', $request->photo);
        $this->assertSame([1200, 600, IMAGETYPE_JPEG], array_slice(getimagesizefromstring(Storage::disk('local')->get($request->photo)), 0, 3));
        $this->assertSame([], Storage::disk('public')->allFiles());

        $this->get(route('admin.requests.photo', $request->number))->assertOk()->assertHeader('Content-Type', 'image/jpeg')->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->get(route('admin.requests.show', $request->number))->assertOk()->assertSee(route('admin.requests.photo', $request->number), false);
        auth('admin')->logout();
        $this->get(route('admin.requests.photo', $request->number))->assertRedirect();
    }

    public function test_one_address_sends_ten_requests_an_hour_at_most(): void
    {
        for ($i = 0; $i < SpecialRequestForm::MAX; $i++) {
            $this->form()->call('send')->assertHasNoErrors();
        }
        $this->form()->call('send')->assertHasErrors('send');
        $this->assertSame(SpecialRequestForm::MAX, SpecialRequest::query()->count());
    }

    public function test_only_its_buyer_opens_it_and_others_need_the_phone(): void
    {
        $buyer = $this->buyer();
        $request = $this->request(['customer_id' => $buyer->id]);
        $url = '/request/'.$request->number;

        $this->get($url)->assertRedirect(route('track', $request->number));
        $this->get('/track/'.$request->number)->assertOk()->assertDontSee('ماكينة قهوة');
        Livewire::test(TrackOrder::class)->set('no', (string) $request->number)->set('phone', '01199999999')->call('track')->assertHasErrors('track');
        $this->get($url)->assertRedirect();
        Livewire::test(TrackOrder::class)->set('no', (string) $request->number)->set('phone', '01012345678')->call('track')->assertRedirect(route('request.show', $request->number));
        $this->get($url)->assertOk()->assertSee('ماكينة قهوة');
        $this->get('/track/'.$request->number)->assertRedirect(route('request.show', $request->number));

        $this->flushSession();
        $this->actingAs($this->buyer('other@example.test'), 'customer')->get($url)->assertRedirect();
        $this->actingAs($buyer, 'customer')->get($url)->assertOk();
        $this->get('/request/99999')->assertRedirect(route('track', 99999));
    }

    public function test_a_signed_in_buyers_request_is_theirs_and_starts_with_their_name(): void
    {
        $buyer = $this->buyer();
        $this->actingAs($buyer, 'customer');
        Livewire::test(SpecialRequestForm::class)->assertSet('name', 'سارة أحمد')
            ->set('item', 'https://example.com/p/1')->set('phone', '01012345678')->set('city', 'القاهرة')->call('send')->assertHasNoErrors();
        $this->assertSame($buyer->id, SpecialRequest::query()->sole()->customer_id);
    }

    public function test_the_price_sets_the_deposit_and_the_message(): void
    {
        $this->boss();
        $request = $this->request();
        $page = Livewire::test(SpecialRequestShow::class, ['request' => $request]);
        $this->assertStringContainsString('نجهّز لك السعر', SpecialRequests::message($request));

        $page->set('price', '0')->call('savePrice')->assertHasErrors('price');
        $page->call('move', 'new', 'contacted')->assertHasNoErrors()->call('move', 'contacted', 'deposit')->assertHasErrors('state')->assertSee('احفظ السعر أولاً');
        $page->call('askDeposit')->assertHasErrors('state')->assertSet('asking', null);
        $page->set('price', '١٢٥٥')->call('savePrice')->assertHasNoErrors()->assertSet('price', '1255.00');

        $request->refresh();
        $this->assertSame(['1255.000', '627.500', 50, '627.500'], [$request->price, $request->deposit, $request->deposit_percent, $request->rest()]);
        $message = SpecialRequests::message($request);
        foreach (['أحمد علي', (string) $request->number, 'السعر 1255.00 ج.م', 'العربون 627.50 ج.م (50%)', 'والباقي 627.50 ج.م', 'التوصيل إلى القاهرة', '20 إلى 30 يوماً'] as $part) {
            $this->assertStringContainsString($part, $message);
        }
        $this->get(route('admin.requests.show', $request->number))->assertSee('https://wa.me/201012345678?text='.rawurlencode($message), false);

        // A new percent is for new prices; this one stays as it was offered.
        Setting::write(SpecialRequests::PERCENT, '30');
        $this->assertSame('627.500', $request->fresh()->deposit);
        $page->set('price', '1000')->call('savePrice');
        $this->assertSame(['300.000', 30], [$request->fresh()->deposit, $request->fresh()->deposit_percent]);

        // Paid: the price is closed.
        $page->call('move', 'contacted', 'deposit')->assertHasErrors('state')->assertSee('سجّل العربون بمبلغه وطريقته أولاً.');
        $page->call('askDeposit')->assertSet('paid', '300.00')->set('method', 'instapay')->call('saveDeposit')->assertHasNoErrors()->set('price', '900')->call('savePrice')->assertHasErrors('state');
        $this->assertSame('1000.000', $request->fresh()->price);
        $this->assertSame(['request.move', 'request.price', 'request.price', 'request.deposit'], AdminLog::query()->where('subject_type', 'request')->orderBy('id')->pluck('action')->all());
        $this->get('/admin/logs')->assertOk()->assertSee('تسعير طلب خاص');
    }

    public function test_a_price_that_reaches_the_free_shipping_amount_delivers_free(): void
    {
        $this->boss();
        Setting::write(FreeShipping::KEY, '10000.000');
        $request = $this->request();
        $page = Livewire::test(SpecialRequestShow::class, ['request' => $request]);

        $page->set('price', '9999.99')->call('savePrice')->assertHasNoErrors()->assertSee('يُضاف حسب المحافظة');
        $this->assertFalse($request->fresh()->free_delivery);
        $page->set('price', '10000')->call('savePrice')->assertHasNoErrors()->assertDontSee('يُضاف حسب المحافظة');
        $this->assertTrue($request->fresh()->free_delivery);
        $this->assertStringContainsString('السعر 10000.00 ج.م، والتوصيل إلى القاهرة مجاني.', SpecialRequests::message($request->fresh()));
    }

    public function test_it_moves_one_step_at_a_time_and_the_buyer_sees_it(): void
    {
        $this->boss();
        $request = $this->request(['price' => '1000.000', 'deposit' => '500.000', 'deposit_percent' => 50]);
        $page = Livewire::test(SpecialRequestShow::class, ['request' => $request]);

        $page->call('move', 'new', 'bought')->assertHasErrors('state');
        foreach (['new' => 'contacted', 'contacted' => 'deposit', 'deposit' => 'bought', 'bought' => 'arrived'] as $from => $to) {
            $to === 'deposit' ? $page->call('askDeposit')->set('method', 'wallet')->call('saveDeposit')->assertHasNoErrors() : $page->call('move', $from, $to)->assertHasNoErrors();
            $this->assertStringContainsString((string) $request->number, SpecialRequests::message($request->fresh()));
        }
        $this->assertSame(S::Arrived, $request->fresh()->status);
        $this->assertEqualsCanonicalizing(['contacted', 'deposit', 'bought', 'arrived'], array_keys($request->fresh()->dates));
        // A button from an old page changes nothing, and it is delivered as an order only (SpecialOrdersTest).
        $page->call('move', 'bought', 'arrived')->assertHasErrors('state')->call('move', 'arrived', 'delivered')->assertHasErrors('state')->assertSee('حوّله إلى طلب شحن');
        // Back one step forgets its date.
        $page->call('move', 'arrived', 'bought')->assertHasNoErrors();
        $this->assertEqualsCanonicalizing(['contacted', 'deposit', 'bought'], array_keys($request->fresh()->dates));
        $page->call('move', 'bought', 'arrived')->assertHasNoErrors();

        app(SpecialRequests::class)->find($request->number, $request->phone);
        $this->get('/request/'.$request->number)->assertOk()->assertSeeInOrder(['استلمنا الطلب', 'وصل إلى مصر', 'لم يتم بعد', 'السعر', '1000.00', 'العربون المدفوع', '500.00']);
    }

    public function test_cancelling_needs_a_reason_the_buyer_sees(): void
    {
        $this->boss();
        $request = $this->request();
        $page = Livewire::test(SpecialRequestShow::class, ['request' => $request]);
        $page->call('move', 'new', 'cancelled');
        $this->assertSame(S::New, $request->fresh()->status);

        $page->call('ask', 'cancel')->set('reason', 'لا')->call('cancelRequest')->assertHasErrors('reason')
            ->set('reason', 'المنتج غير متوفر في الخليج')->call('cancelRequest')->assertHasNoErrors();
        $this->assertSame(S::Cancelled, $request->fresh()->status);
        $this->assertStringContainsString('المنتج غير متوفر في الخليج', SpecialRequests::message($request->fresh()));

        app(SpecialRequests::class)->find($request->number, $request->phone);
        $this->get('/request/'.$request->number)->assertOk()->assertSee('أُلغي الطلب. السبب: المنتج غير متوفر في الخليج');

        $page->call('move', 'cancelled', 'new')->assertHasNoErrors();
        $this->assertSame([S::New, null, null], [$request->fresh()->status, $request->fresh()->cancel_reason, $request->fresh()->dates]);
    }

    public function test_the_list_has_tabs_and_search_and_the_home_page_counts_new_ones(): void
    {
        $this->boss();
        $new = $this->request();
        $old = $this->request(['status' => 'bought', 'name' => 'منى سعيد', 'phone' => '01155555555', 'item' => 'خلاط كينوود']);

        $this->get('/admin')->assertOk()->assertSee('طلب خاص جديد');
        $this->get('/admin/requests')->assertOk()->assertSee('طلبات خاصة')->assertSee($new->name)->assertSee($old->name);
        Livewire::test(SpecialRequestList::class)->set('tab', 'new')->assertSee($new->name)->assertDontSee($old->name)
            ->set('tab', 'open')->assertSee($old->name)->assertDontSee($new->name)
            ->set('tab', 'nothing')->assertSee($new->name)
            ->set('q', '٠١١٥٥٥')->assertSee($old->name)->assertDontSee($new->name)
            ->set('q', 'ديلونجي')->assertSee($new->name)->assertDontSee($old->name)
            ->set('q', (string) $old->number)->assertSee($old->name)->assertDontSee($new->name);
    }

    public function test_the_percent_and_the_time_are_in_the_settings(): void
    {
        $this->boss();
        $form = Livewire::test(Settings::class)->assertSet('special_deposit_percent', '50')->assertSet('special_days', '20 إلى 30 يوماً');
        $form->set('special_deposit_percent', '0')->call('save')->assertHasErrors('special_deposit_percent');
        $form->set('special_deposit_percent', '101')->call('save')->assertHasErrors('special_deposit_percent');
        $form->set('special_deposit_percent', '٤٠%')->set('special_days', ' 15 إلى 25 يوماً ')->call('save')->assertHasNoErrors();
        $this->assertSame([40, '15 إلى 25 يوماً'], [SpecialRequests::percent(), SpecialRequests::days()]);
        $this->assertArrayHasKey('نسبة العربون %', AdminLog::query()->where('action', 'settings.update')->latest('id')->firstOrFail()->changes);
    }

    public function test_staff_with_orders_hear_of_it_and_others_do_not(): void
    {
        $orders = Admin::query()->forceCreate(['name' => 'أحمد', 'email' => 'a@example.test', 'password' => 'secret123', 'is_primary' => false, 'permissions' => ['orders']]);
        $money = Admin::query()->forceCreate(['name' => 'منى', 'email' => 'm@example.test', 'password' => 'secret123', 'is_primary' => false, 'permissions' => ['money']]);
        $this->form()->call('send')->assertHasNoErrors();
        $this->assertSame([1, 0], [Inbox::of($orders)->count(), Inbox::of($money)->count()]);
    }

    public function test_erasing_a_buyer_erases_their_requests(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('special-requests/a.jpg', 'x');
        $this->boss();
        $buyer = $this->buyer();
        $buyer->forceFill(['phone' => '01012345678'])->save();
        $open = $this->request(['customer_id' => $buyer->id, 'photo' => 'special-requests/a.jpg']);
        $done = $this->request(['status' => 'delivered', 'price' => '100.000', 'deposit' => '50.000']);
        $held = $this->request(['status' => 'deposit']);
        $other = $this->request(['phone' => '01199999999']);

        try {
            EraseCustomer::run($buyer);
            $this->fail('A paid deposit must stop it.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString((string) $held->number, $e->getMessage());
        }
        $held->delete();
        EraseCustomer::run($buyer->fresh());

        $this->assertNull($open->fresh());
        Storage::disk('local')->assertMissing('special-requests/a.jpg');
        $this->assertSame(['deleted', '100.000'], [$done->fresh()->phone, $done->fresh()->price]);
        $this->assertSame('أحمد علي', $other->fresh()->name);
    }
}
