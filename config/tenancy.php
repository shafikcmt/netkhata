<?php

return [
    'root_domain' => env('TENANT_ROOT_DOMAIN'),

    // Networks no router address may fall in: the server's own containers. Comma separated CIDRs.
    'router_blocked_networks' => array_values(array_filter(explode(',', (string) env('ROUTER_BLOCKED_NETWORKS', '')))),
];
