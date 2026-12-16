<?php

namespace App\Http\Requests\Company;

class UpdateSiteRequest extends SiteFormRequest
{
    protected function ignoreSiteId(): ?int
    {
        $site = $this->route('site');

        return is_object($site) ? (int) $site->id : ($site ? (int) $site : null);
    }
}
