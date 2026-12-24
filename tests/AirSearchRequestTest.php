<?php
declare(strict_types=1);

namespace Uiskz\Air\Tests;

use PHPUnit\Framework\TestCase;
use Uiskz\Air\AirSearchRequest;

final class AirSearchRequestTest extends TestCase
{
    public function testOriginalProvidersAreReadAsUniqueIntegers(): void
    {
        $this->assertSame([42, 9], $this->request(['originalProviders' => ['42', 9, 42, 0, 'x']])->originalProviders);
    }

    public function testOriginalProvidersAreEmptyByDefault(): void
    {
        $this->assertSame([], $this->request()->originalProviders);
        $this->assertSame([], $this->request(['originalProviders' => null])->originalProviders);
    }

    public function testStringKeyDiffersForOriginalProviders(): void
    {
        $all = (string)$this->request();
        $limited = (string)$this->request(['originalProviders' => [42, 9]]);

        $this->assertStringEndsWith('&1_0_0&Y', $all);
        $this->assertSame($all . '&op9_42', $limited);
        $this->assertSame($limited, (string)$this->request(['originalProviders' => [9, 42]]));
    }

    private function request(array $data = []): AirSearchRequest
    {
        return new class ($data + [
            'id' => 'search-1',
            'adults' => 1,
            'children' => 0,
            'infants' => 0,
            'class' => 'Y',
            'trips' => [['origin' => 'ALA', 'destination' => 'NQZ']],
        ]) extends AirSearchRequest {
            /** The trips are not what is tested here */
            protected function setTrips(array $trips): void
            {
            }
        };
    }
}
