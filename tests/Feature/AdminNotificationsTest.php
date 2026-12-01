<?php

namespace HoangPhamDev\SimpleAdminGenerator\Tests\Feature;

use HoangPhamDev\SimpleAdminGenerator\Models\Admin;
use HoangPhamDev\SimpleAdminGenerator\Notifications\AdminNotification;
use HoangPhamDev\SimpleAdminGenerator\Services\AdminNotificationSender;
use HoangPhamDev\SimpleAdminGenerator\Tests\TestCase;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;

class AdminNotificationsTest extends TestCase
{
    private bool $transactionStarted = false;

    protected function setUp(): void
    {
        parent::setUp();
        DB::beginTransaction();
        $this->transactionStarted = true;
    }

    protected function tearDown(): void
    {
        if ($this->transactionStarted) {
            DB::rollBack();
        }

        parent::tearDown();
    }

    public function testSenderTargetsAllAdminsSuperUsersOrOneAdmin(): void
    {
        $regular = $this->admin();
        $super = $this->admin(true);
        $deleted = $this->admin();
        $deleted->delete();

        $sender = app(AdminNotificationSender::class);
        $sender->sendToAll($this->notification('All'));
        $sender->sendToSuperUsers($this->notification('Super'));
        $sender->sendToAdmin($regular->id, $this->notification('One'));

        $this->assertEqualsCanonicalizing(['All', 'One'], $regular->notifications()->get()->pluck('data.title')->all());
        $this->assertEqualsCanonicalizing(['All', 'Super'], $super->notifications()->get()->pluck('data.title')->all());
        $this->assertSame(0, $deleted->notifications()->count());
    }

    public function testSenderRejectsDeletedAndMissingAdmins(): void
    {
        $deleted = $this->admin();
        $deleted->delete();

        foreach ([$deleted->id, 0] as $id) {
            try {
                app(AdminNotificationSender::class)->sendToAdmin($id, $this->notification('One'));
                $this->fail('Expected an unavailable admin to be rejected.');
            } catch (ModelNotFoundException $exception) {
                $this->assertEquals([$id], $exception->getIds());
            }
        }
    }

    public function testDropdownShowsTenAndMarksOnlyTheOpenedNotificationOfCurrentAdmin(): void
    {
        $admin = $this->admin();
        $other = $this->admin();
        $this->freezeTime();

        $admin->notify($this->notification('Older notification'));
        $older = $admin->notifications()->firstOrFail();
        $this->travel(1)->seconds();
        for ($index = 0; $index < 10; $index++) {
            $admin->notify($this->notification("New notification {$index}"));
        }
        $other->notify($this->notification('Private notification'));
        $private = $other->notifications()->firstOrFail();

        Route::view('/notification-navbar', 'sag::layouts.app')->middleware(['web', 'admin']);

        $selected = $admin->notifications()->where('data->title', 'New notification 0')->firstOrFail();
        $openUrl = route('sag.notifications.open', $selected->id);
        $html = $this->actingAs($admin, 'admin')->get('/notification-navbar')
            ->assertOk()
            ->assertSee('New notification 0')
            ->assertSee($openUrl)
            ->assertDontSee('Older notification')
            ->assertDontSee('Private notification')
            ->assertDontSee('Manage notifications')
            ->getContent();
        $this->assertSame(10, substr_count($html, 'dropdown-item text-wrap text-break font-weight-bold'));
        $this->assertSame(11, $admin->unreadNotifications()->count());

        $this->post(route('sag.notifications.open', $private->id))->assertNotFound();
        $this->post($openUrl)->assertRedirect('/example/42');
        $readAt = $selected->fresh()->read_at;
        $this->assertNotNull($readAt);
        $this->travel(1)->seconds();
        $this->post($openUrl)->assertRedirect('/example/42');
        $this->assertEquals($readAt, $selected->fresh()->read_at);
        $this->assertSame(10, $admin->unreadNotifications()->count());
        $this->assertNull($older->fresh()->read_at);
        $this->assertNull($private->fresh()->read_at);
    }

    public function testNavbarBulkActionsAffectOnlyTheNotificationsRenderedInTheDropdown(): void
    {
        $admin = $this->admin();
        $other = $this->admin();
        $hiddenRead = $this->storedNotification($admin, now()->subDays(3), read: true);
        $hiddenUnread = $this->storedNotification($admin, now()->subDays(2));
        $otherRead = $this->storedNotification($other, now(), read: true);
        $hostUnread = $this->storedNotification($admin, now(), 'host.notification');
        $visibleRead = $this->storedNotification($admin, now()->subDay(), read: true);
        $visibleUnread = [];
        for ($index = 0; $index < 9; $index++) {
            $visibleUnread[] = $this->storedNotification($admin, now()->subDay());
        }

        Route::view('/notification-navbar', 'sag::layouts.app')->middleware(['web', 'admin']);
        $html = $this->actingAs($admin, 'admin')->get('/notification-navbar')->assertOk()->getContent();
        preg_match('~action="([^"]*/notifications/read-all\?[^"]+)"~', $html, $markAction);
        preg_match('~action="([^"]*/notifications/read\?[^"]+)"~', $html, $deleteAction);
        $markUrl = html_entity_decode($markAction[1]);
        $deleteUrl = html_entity_decode($deleteAction[1]);

        $newArrival = $this->storedNotification($admin, now(), read: true);
        $this->from('/notification-navbar')->delete($deleteUrl)->assertRedirect('/notification-navbar');
        $this->assertDatabaseMissing('notifications', ['id' => $visibleRead]);
        $this->assertDatabaseHas('notifications', ['id' => $visibleUnread[0], 'read_at' => null]);

        $this->post($markUrl . '&ids[10]=' . $hiddenUnread)->assertForbidden();
        $this->post($markUrl)->assertRedirect('/notification-navbar');
        $this->assertSame(9, $admin->readNotifications()->whereKey($visibleUnread)->count());
        $this->assertDatabaseHas('notifications', ['id' => $hiddenUnread, 'read_at' => null]);
        $this->assertDatabaseHas('notifications', ['id' => $hostUnread, 'read_at' => null]);

        $this->delete($deleteUrl)->assertRedirect('/notification-navbar');
        $this->assertSame(0, $admin->notifications()->whereKey($visibleUnread)->count());
        $this->assertDatabaseHas('notifications', ['id' => $hiddenRead]);
        $this->assertDatabaseHas('notifications', ['id' => $newArrival]);
        $this->assertDatabaseHas('notifications', ['id' => $otherRead]);
    }

    public function testManagementRequiresSuperUserAndDoesNotMarkOtherRecipientsRead(): void
    {
        $regular = $this->admin();
        $regular->notify($this->notification('For another admin'));

        $this->get(route('sag.notifications.index'))->assertRedirect(route('sag.login'));
        $this->actingAs($regular, 'admin')->get(route('sag.notifications.index'))->assertForbidden();
        $this->post(route('sag.notifications.prune'), ['days' => 1])->assertForbidden();

        $this->actingAs($this->admin(true), 'admin')->get(route('sag.notifications.index'))
            ->assertOk()->assertSee('For another admin')->assertSee($regular->email);
        $this->assertNull($regular->notifications()->firstOrFail()->read_at);
        $this->postJson(route('sag.notifications.prune'), ['days' => 2])->assertJsonValidationErrors('days');
    }

    public static function cutoffDays(): array
    {
        return [[1], [3], [7], [30]];
    }

    #[DataProvider('cutoffDays')]
    public function testManagementPrunesOnlyPackageNotificationsStrictlyOlderThanCutoff(int $days): void
    {
        $this->freezeTime();
        $recipient = $this->admin();
        $atCutoff = now()->subDays($days);
        $expired = $this->storedNotification($recipient, $atCutoff->copy()->subSecond());
        $boundary = $this->storedNotification($recipient, $atCutoff);
        $otherType = $this->storedNotification($recipient, $atCutoff->copy()->subSecond(), 'host.notification');

        $this->actingAs($this->admin(true), 'admin')
            ->post(route('sag.notifications.prune'), ['days' => $days])
            ->assertRedirect(route('sag.notifications.index'))
            ->assertSessionHas('success', 'Deleted 1 notifications.');

        $this->assertDatabaseMissing('notifications', ['id' => $expired]);
        $this->assertDatabaseHas('notifications', ['id' => $boundary]);
        $this->assertDatabaseHas('notifications', ['id' => $otherType]);
    }

    public function testManagementPrunesReadNotificationsWithoutDeletingUnreadNotifications(): void
    {
        $this->freezeTime();
        $recipient = $this->admin();
        $old = now()->subDays(8);
        $read = $this->storedNotification($recipient, $old, read: true);
        $unread = $this->storedNotification($recipient, $old);
        $boundary = $this->storedNotification($recipient, now()->subDays(7), read: true);
        $otherType = $this->storedNotification($recipient, $old, 'host.notification', read: true);

        $this->actingAs($this->admin(true), 'admin')
            ->postJson(route('sag.notifications.prune'), ['days' => 7, 'mode' => 'invalid'])
            ->assertJsonValidationErrors('mode');
        $this->assertDatabaseHas('notifications', ['id' => $read]);

        $this->post(route('sag.notifications.prune'), ['days' => 7, 'mode' => 'read'])
            ->assertRedirect(route('sag.notifications.index'))
            ->assertSessionHas('success', 'Deleted 1 notifications.');
        $this->assertDatabaseMissing('notifications', ['id' => $read]);
        $this->assertDatabaseHas('notifications', ['id' => $unread]);
        $this->assertDatabaseHas('notifications', ['id' => $boundary]);
        $this->assertDatabaseHas('notifications', ['id' => $otherType]);

        $this->post(route('sag.notifications.prune'), ['days' => 7, 'mode' => 'all'])
            ->assertSessionHas('success', 'Deleted 1 notifications.');
        $this->assertDatabaseMissing('notifications', ['id' => $unread]);
    }

    public function testCommandValidatesDaysAndUsesSharedPruning(): void
    {
        $admin = $this->admin();
        $expired = $this->storedNotification($admin, now()->subDays(91));
        $read = $this->storedNotification($admin, now()->subDays(91), read: true);

        foreach ([[], ['--days' => '0'], ['--days' => '2.5']] as $options) {
            $this->artisan('sag:notifications:prune', $options)->assertExitCode(1);
        }
        $this->assertDatabaseHas('notifications', ['id' => $expired]);

        $this->artisan('sag:notifications:prune', ['--days' => '90', '--read-only' => true])
            ->expectsOutput('Deleted 1 notifications.')->assertExitCode(0);
        $this->assertDatabaseMissing('notifications', ['id' => $read]);
        $this->assertDatabaseHas('notifications', ['id' => $expired]);
        $this->storedNotification($admin, now()->subDays(91), read: true);

        $this->artisan('sag:notifications:prune', ['--days' => '90'])
            ->expectsOutput('Deleted 2 notifications.')->assertExitCode(0);
        $this->assertDatabaseMissing('notifications', ['id' => $expired]);
    }

    private function admin(bool $superUser = false): Admin
    {
        return Admin::query()->create([
            'first_name' => 'Test',
            'last_name' => 'Admin',
            'email' => Str::uuid() . '@example.test',
            'password' => 'unused',
            'is_super_user' => $superUser,
        ]);
    }

    private function notification(string $title): AdminNotification
    {
        return new AdminNotification($title, 'example.route', ['id' => 42]);
    }

    private function storedNotification(
        Admin $admin,
        $createdAt,
        string $type = AdminNotification::class,
        bool $read = false,
    ): string {
        $notification = $admin->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => $type,
            'data' => $this->notification('Stored notification')->toDatabase($admin),
            'created_at' => $createdAt,
            'read_at' => $read ? now() : null,
        ]);

        return $notification->id;
    }
}
