<?php

namespace Tests\Feature\Business;

use App\Payments\HostNames;
use Tests\TestCase;

final class HostNamesTest extends TestCase
{
    public function test_a_name_counts_only_if_it_leads_back_to_the_address(): void
    {
        $names = new HostNames(
            fn (string $ip) => ['192.0.2.1' => 'proxy.library.example.edu', '198.51.100.7' => 'proxy.library.example.edu', '2001:db8::1' => 'six.example.edu', '192.0.2.9' => '192.0.2.9'][$ip] ?? false,
            fn (string $name) => ['proxy.library.example.edu' => ['192.0.2.1', '192.0.2.2'], 'six.example.edu' => ['2001:0db8:0:0:0:0:0:1']][$name] ?? [],
        );

        $this->assertSame('proxy.library.example.edu', $names->of('192.0.2.1'));
        $this->assertSame('six.example.edu', $names->of('2001:db8::1'));
        // Somebody has called their own address like the library.
        $this->assertNull($names->of('198.51.100.7'));
        $this->assertNull($names->of('192.0.2.9'));
        $this->assertNull($names->of('192.0.2.10'));
    }
}
