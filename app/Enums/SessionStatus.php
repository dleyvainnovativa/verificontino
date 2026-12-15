<?php

namespace App\Enums;

/**
 * Lifecycle of a verification session. The spine of the whole flow:
 * Created → InProgress → Processing → (Completed | Failed) with Expired
 * and Cancelled as terminal side exits.
 */
enum SessionStatus: string
{
    case Created = 'created';
    case InProgress = 'in_progress';
    case Processing = 'processing';
    case Completed = 'completed';
    case Failed = 'failed';
    case Expired = 'expired';
    case Cancelled = 'cancelled';

    /** Statuses the session can no longer move out of. */
    public function isTerminal(): bool
    {
        return in_array($this, [
            self::Completed,
            self::Failed,
            self::Expired,
            self::Cancelled,
        ], true);
    }

    /** Whether the user may still open and work through the hosted flow. */
    public function isOpenForCapture(): bool
    {
        return in_array($this, [self::Created, self::InProgress], true);
    }

    public function label(): string
    {
        return match ($this) {
            self::Created => 'Creada',
            self::InProgress => 'En progreso',
            self::Processing => 'Procesando',
            self::Completed => 'Completada',
            self::Failed => 'Fallida',
            self::Expired => 'Expirada',
            self::Cancelled => 'Cancelada',
        };
    }

    /** Soft badge tint class (see public/css/admin.css). */
    public function badgeClass(): string
    {
        return match ($this) {
            self::Completed => 'b--ok',
            self::Failed => 'b--bad',
            self::Processing, self::InProgress => 'b--warn',
            self::Created => 'b--info',
            self::Expired, self::Cancelled => 'b--muted',
        };
    }
}
