<?php

namespace App\Models;

use App\Enums\GuardianMessageStatus;
use App\Enums\GuardianMessageType;
use App\Enums\MessageChannel;
use Database\Factories\GuardianMessageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One WhatsApp message to one parent, kept as a log of what the platform told them.
 *
 * @property GuardianMessageType $type
 * @property GuardianMessageStatus $status
 * @property MessageChannel $channel The channel it was (last) sent on.
 * @property string $phone International format without the plus sign, e.g. 201012345678.
 * @property list<string> $parameters
 * @property Carbon|null $sent_at
 */
#[Fillable(['student_id', 'guardian_id', 'type', 'channel', 'phone', 'parameters', 'body', 'status', 'error', 'provider_message_id', 'sent_at'])]
class GuardianMessage extends Model
{
    /** @use HasFactory<GuardianMessageFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<Student, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    /**
     * @return BelongsTo<Guardian, $this>
     */
    public function guardian(): BelongsTo
    {
        return $this->belongsTo(Guardian::class, 'guardian_id');
    }

    public function markSent(string $providerMessageId, MessageChannel $channel = MessageChannel::WhatsApp): void
    {
        $this->update([
            'status' => GuardianMessageStatus::Sent,
            'channel' => $channel,
            'provider_message_id' => $providerMessageId,
            'sent_at' => now(),
            'error' => null,
        ]);
    }

    public function markFailed(string $error): void
    {
        $this->update(['status' => GuardianMessageStatus::Failed, 'error' => $error]);
    }

    protected function casts(): array
    {
        return [
            'type' => GuardianMessageType::class,
            'status' => GuardianMessageStatus::class,
            'channel' => MessageChannel::class,
            'parameters' => 'array',
            'sent_at' => 'datetime',
        ];
    }
}
