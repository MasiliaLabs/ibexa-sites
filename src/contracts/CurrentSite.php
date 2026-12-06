<?php

declare(strict_types=1);

namespace Masilia\Contracts\IbexaSites;

/** The site of the request (or of the command) that is running: the one that holds its siteaccess. */
interface CurrentSite
{
    /** The name of the current siteaccess, or null when there is none (a command, a worker) */
    public function siteaccess(): ?string;

    /** The site of the current siteaccess, or null when there is none or no site holds it */
    public function site(): ?Site;
}
