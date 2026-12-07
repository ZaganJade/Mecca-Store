<?php

namespace App\Modules\Promotion\Infrastructure;

use App\Modules\Promotion\Contracts\SocialPublicationRequest;
use App\Modules\Promotion\Contracts\SocialPublicationResult;
use App\Modules\Promotion\Contracts\SocialPublisherPort;

/** Driver mock deterministik AD-11: tidak menggunakan jaringan atau kredensial. */
final class ManualSocialPublisher implements SocialPublisherPort
{
    public function publish(SocialPublicationRequest $request): SocialPublicationResult
    {
        return new SocialPublicationResult(postRef: null, mode: 'manual');
    }
}
