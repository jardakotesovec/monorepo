<?php

/* Called by the seed.php of the core: a server on which authors post by themselves. */

use Pkp\Core\Models\Context as Server;

return function (Server $server): void {
    $server->update(['authors_can_post' => true]);
};
