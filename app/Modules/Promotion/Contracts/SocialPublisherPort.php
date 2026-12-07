<?php

namespace App\Modules\Promotion\Contracts;

interface SocialPublisherPort
{
    public function publish(SocialPublicationRequest $request): SocialPublicationResult;
}
