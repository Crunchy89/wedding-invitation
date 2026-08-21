<?php

namespace Tests\Unit\Entities;

use App\Entities\Wedding;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class WeddingEntityTest extends CIUnitTestCase
{
    private function wedding(array $data = []): Wedding
    {
        return new Wedding(array_merge([
            'slug'           => 'andi-sari',
            'groom_name'     => 'Andi',
            'bride_name'     => 'Sari',
            'wedding_date'   => date('Y-m-d', strtotime('+10 days')),
            'payment_status' => 'paid',
            'is_published'   => 0,
            'theme_key'      => 'garden',
        ], $data));
    }

    public function testCoupleName(): void
    {
        $this->assertSame('Andi & Sari', $this->wedding()->coupleName());
    }

    public function testThemeKeyFallsBackToGarden(): void
    {
        $this->assertSame('garden', $this->wedding(['theme_key' => 'unknown'])->themeKey());
        $this->assertSame('ivory', $this->wedding(['theme_key' => 'Ivory'])->themeKey());
    }

    public function testInviteViewMatchesTheme(): void
    {
        $this->assertSame('invite/show_dusk', $this->wedding(['theme_key' => 'dusk'])->inviteView());
        $this->assertSame('invite/show', $this->wedding(['theme_key' => 'garden'])->inviteView());
    }

    public function testIsExpiredUsesCalendarDate(): void
    {
        $this->assertTrue($this->wedding([
            'wedding_date' => date('Y-m-d', strtotime('-1 day')),
        ])->isExpired());

        $this->assertFalse($this->wedding([
            'wedding_date' => date('Y-m-d'),
        ])->isExpired());
    }

    public function testCanPublishRequiresPaidUnpublishedNotExpired(): void
    {
        $this->assertTrue($this->wedding()->canPublish());

        $this->assertFalse($this->wedding(['payment_status' => 'pending'])->canPublish());
        $this->assertFalse($this->wedding(['is_published' => 1])->canPublish());
        $this->assertFalse($this->wedding([
            'wedding_date' => date('Y-m-d', strtotime('-1 day')),
        ])->canPublish());
    }

    public function testPublicStatusLabel(): void
    {
        $this->assertSame('Draf', $this->wedding()->publicStatusLabel());
        $this->assertSame('Terbit', $this->wedding(['is_published' => 1])->publicStatusLabel());
        $this->assertSame('Kadaluarsa', $this->wedding([
            'wedding_date' => date('Y-m-d', strtotime('-3 days')),
        ])->publicStatusLabel());
    }

    public function testSectionFlagsDefaultAllOn(): void
    {
        $flags = $this->wedding()->sectionFlags();
        $this->assertTrue($flags['opening']);
        $this->assertTrue($flags['rsvp']);
        $this->assertTrue($this->wedding()->showsSection('gallery'));
    }

    public function testSectionFlagsRespectJsonOverrides(): void
    {
        $wedding = $this->wedding([
            'invite_sections' => json_encode(['gallery' => false, 'gift' => false]),
        ]);

        $this->assertFalse($wedding->showsSection('gallery'));
        $this->assertFalse($wedding->showsSection('gift'));
        $this->assertTrue($wedding->showsSection('rsvp'));
    }

    public function testIsLiveRequiresPublishedAndNotExpired(): void
    {
        $this->assertFalse($this->wedding()->isLive());
        $this->assertTrue($this->wedding(['is_published' => 1])->isLive());
    }
}
