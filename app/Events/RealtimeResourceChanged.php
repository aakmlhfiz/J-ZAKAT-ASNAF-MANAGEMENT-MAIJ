<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class RealtimeResourceChanged implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public string $resource,
        public string $action,
        public int|string|null $id = null,
        public ?int $portalUserId = null,
        public ?int $actorId = null,
        public ?string $actorGuard = null,
        public array $data = [],
        public ?string $message = null,
    ) {}

    /**
     * @return array<int, PrivateChannel>
     */
    public function broadcastOn(): array
    {
        $channels = [new PrivateChannel('admin.resources')];

        if ($this->portalUserId) {
            $channels[] = new PrivateChannel('portal-user.'.$this->portalUserId);
        }

        return $channels;
    }

    public function broadcastAs(): string
    {
        return 'RealtimeResourceChanged';
    }

    /**
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [
            'resource' => $this->resource,
            'action' => $this->action,
            'id' => $this->id,
            'actor_id' => $this->actorId,
            'actor_guard' => $this->actorGuard,
            'data' => $this->data,
            'message' => $this->message,
            'occurred_at' => now()->toIso8601String(),
        ];
    }
}
