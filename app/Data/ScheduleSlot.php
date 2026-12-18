<?php

namespace App\Data;

use App\Enums\Weekday;
use Illuminate\Support\Carbon;

/**
 * One weekly time slot as entered in a form, with times normalized to H:i:s.
 */
final readonly class ScheduleSlot
{
    public function __construct(
        public Weekday $day,
        public string $startsAt,
        public string $endsAt,
        public ?int $roomId,
    ) {}

    /**
     * @param  array{day_of_week: Weekday|int|string, starts_at: string, ends_at: string, room_id?: int|string|null}  $item
     */
    public static function fromFormItem(array $item): self
    {
        return new self(
            day: $item['day_of_week'] instanceof Weekday ? $item['day_of_week'] : Weekday::from((int) $item['day_of_week']),
            startsAt: Carbon::parse($item['starts_at'])->format('H:i:s'),
            endsAt: Carbon::parse($item['ends_at'])->format('H:i:s'),
            roomId: filled($item['room_id'] ?? null) ? (int) $item['room_id'] : null,
        );
    }

    public function overlaps(self $other): bool
    {
        return $this->day === $other->day
            && $this->startsAt < $other->endsAt
            && $this->endsAt > $other->startsAt;
    }

    public function label(): string
    {
        return sprintf('%s %s–%s', $this->day->getLabel(), substr($this->startsAt, 0, 5), substr($this->endsAt, 0, 5));
    }
}
