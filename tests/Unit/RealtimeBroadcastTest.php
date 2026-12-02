<?php

namespace Tests\Unit;

use App\Events\HadKifayahRecalculationProgress;
use App\Events\NotificationCreated;
use App\Events\RealtimeResourceChanged;
use App\Models\Notification;
use Tests\TestCase;

class RealtimeBroadcastTest extends TestCase
{
    public function test_resource_event_uses_private_admin_and_portal_channels(): void
    {
        $event = new RealtimeResourceChanged(
            resource: 'application',
            action: 'submitted',
            id: 10,
            portalUserId: 7,
        );

        $channels = $event->broadcastOn();

        $this->assertSame('private-admin.resources', $channels[0]->name);
        $this->assertSame('private-portal-user.7', $channels[1]->name);
        $this->assertSame('RealtimeResourceChanged', $event->broadcastAs());
    }

    public function test_notification_event_uses_private_recipient_channels(): void
    {
        $notification = new Notification([
            'user_id' => 7,
            'role' => 'admin',
            'type' => 'test',
            'title' => 'Test',
            'body' => 'Test',
        ]);

        $event = new NotificationCreated($notification);

        $channels = $event->broadcastOn();

        $this->assertSame('private-portal-user.7', $channels[0]->name);
        $this->assertSame('private-role.admin', $channels[1]->name);
    }

    public function test_recalculation_progress_uses_private_admin_channel(): void
    {
        $event = new HadKifayahRecalculationProgress(['status' => 'running'], 3);

        $channels = $event->broadcastOn();

        $this->assertSame('private-admin.hadkifayah', $channels[0]->name);
        $this->assertSame('HadKifayahRecalculationProgress', $event->broadcastAs());
    }
}
