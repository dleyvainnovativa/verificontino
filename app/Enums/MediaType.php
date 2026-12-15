<?php

namespace App\Enums;

/**
 * The artifacts captured during a verification session. Each is stored
 * encrypted off-database; only a reference lives in session_media.
 */
enum MediaType: string
{
    case Selfie = 'selfie';
    case IneFront = 'ine_front';
    case IneBack = 'ine_back';
    case LivenessVideo = 'liveness_video';

    /** The media items a session must have before the pipeline can run. */
    public static function required(): array
    {
        return [self::Selfie, self::IneFront, self::IneBack, self::LivenessVideo];
    }
}
