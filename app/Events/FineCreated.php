<?php

namespace App\Events;

use App\Models\Fine;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class FineCreated
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public Fine $fine,
    ) {}
}
