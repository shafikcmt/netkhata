<?php
declare(strict_types=1);

namespace App\Domain\Router;

/** Takes a client that is already logged in. */
final class MikrotikPppoeDriver implements RouterDriver
{
    public function __construct(private RouterOsClient $client)
    {
    }

    public function suspend(string $username): LineResult
    {
        $this->setDisabled($username, 'yes');

        // Disabling the secret does not end a running session.
        foreach ($this->client->command(['/ppp/active/print', "?name={$username}"]) as $session) {
            $this->client->command(['/ppp/active/remove', "=.id={$session['.id']}"]);
        }

        return LineResult::Done;
    }

    public function restore(string $username): LineResult
    {
        $this->setDisabled($username, 'no');

        return LineResult::Done;
    }

    private function setDisabled(string $username, string $value): void
    {
        $secrets = $this->client->command(['/ppp/secret/print', "?name={$username}"]);
        if (count($secrets) !== 1) {
            throw new RouterException("PPPoE user not found on router: {$username}");
        }
        $this->client->command(['/ppp/secret/set', "=.id={$secrets[0]['.id']}", "=disabled={$value}"]);
    }
}
